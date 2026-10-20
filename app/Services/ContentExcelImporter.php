<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ContentExcelImporter
{
    public const METRICS = ['views', 'likes', 'comments', 'shares', 'saves', 'clicks'];

    public function headers(): array
    {
        return array_merge(array_diff(array_keys(ModuleRegistry::definition('posts')['fields']), ['branch_id']), self::METRICS);
    }

    public function import(string $path, ?int $branchId, ?string $sheet = null): array
    {
        try {
            $zip = new \ZipArchive;
            if ($zip->open($path) === true) {
                $expandedBytes = 0;
                for ($entry = 0; $entry < $zip->numFiles; $entry++) {
                    $expandedBytes += $zip->statIndex($entry)['size'];
                }
                $zip->close();
                if ($expandedBytes > 25 * 1024 * 1024) {
                    throw ValidationException::withMessages(['file' => 'Isi Excel terlalu besar setelah diekstrak. Gunakan file yang lebih kecil.']);
                }
            }
            $reader = IOFactory::createReaderForFile($path, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
            $sheets = $reader->listWorksheetInfo($path);
            $selected = $sheet ?: (in_array('Konten Terupload', array_column($sheets, 'worksheetName'), true) ? 'Konten Terupload' : ($sheets[0]['worksheetName'] ?? null));
            $info = collect($sheets)->firstWhere('worksheetName', $selected);
            if (! $info || $info['totalRows'] > 2000 || $info['totalColumns'] > 40) {
                throw ValidationException::withMessages(['file' => 'Sheet tidak ditemukan atau melebihi batas 2000 baris dan 40 kolom.']);
            }
            $reader->setLoadSheetsOnly($info['worksheetName']);
            $reader->setReadDataOnly(true);
            $book = $reader->load($path);
            try {
                $rows = $book->getSheet(0)->toArray(null, false, false, false);
            } finally {
                $book->disconnectWorksheets();
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['file' => 'File Excel tidak dapat dibaca. Gunakan template .xlsx atau .xls yang valid.']);
        }
        $cbm = app(CbmContentReport::class)->normalize($rows);
        if (! $cbm && $branchId === null) {
            throw ValidationException::withMessages(['branch_id' => 'Semua cabang tersedia untuk format CBM yang memiliki kolom Akun/Akun Tiktok. Pilih satu cabang untuk template standar.']);
        }
        if (! $cbm && count($rows) > 501) {
            throw ValidationException::withMessages(['file' => 'Maksimal 500 baris untuk template standar.']);
        }
        $aliases = [];
        foreach (ModuleRegistry::definition('posts')['fields'] as $key => $field) {
            $aliases[mb_strtolower($field['label'])] = $key;
        }
        $headers = array_map(fn ($value) => $aliases[mb_strtolower(trim((string) $value))] ?? mb_strtolower(trim((string) $value)), array_shift($rows) ?? []);
        if ($cbm) {
            $headers = $cbm['headers'];
            $rows = $cbm['rows'];
        }
        $nonEmpty = array_filter($headers);
        if (! in_array('title', $headers) || ! in_array('platform', $headers) || count($nonEmpty) !== count(array_unique($nonEmpty))) {
            throw ValidationException::withMessages(['file' => 'Header harus memuat title/Judul dan platform, tanpa nama kolom duplikat.']);
        }
        $report = ['branches_created' => 0, 'imported' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];
        $workspaceId = app(WorkspaceContext::class)->id();
        $branches = Branch::visibleTo(auth()->user())->get();
        foreach ($rows as $index => $values) {
            if (! array_filter($values, fn ($value) => $value !== null && $value !== '')) {
                continue;
            }
            try {
                $data = [];
                foreach ($headers as $column => $header) {
                    if (in_array($header, array_merge($this->headers(), ['branch_name', 'before_views', 'before_likes']), true)) {
                        $value = $values[$column] ?? null;
                        $data[$header] = is_string($value) ? trim($value) : $value;
                        if ($data[$header] === '') {
                            $data[$header] = null;
                        }
                    }
                }
                $rowBranchId = $branchId;
                $newBranchName = null;
                if ($cbm) {
                    $name = mb_strtolower(trim($data['branch_name'] ?? ''));
                    $matches = $branches->filter(fn ($branch) => $name !== '' && in_array($name, [mb_strtolower(trim($branch->name)), mb_strtolower(trim($branch->code))], true));
                    if ($matches->count() === 0 && $branchId === null) {
                        $existing = Branch::withTrashed()->where('workspace_id', $workspaceId)->get()
                            ->contains(fn ($branch) => in_array($name, [mb_strtolower(trim($branch->name)), mb_strtolower(trim($branch->code))], true));
                        if ($existing || ! Gate::allows('create', Branch::class)) {
                            throw ValidationException::withMessages(['branch_name' => 'Cabang tidak dapat diakses atau Anda tidak berhak membuat cabang.']);
                        }
                        Validator::make(['name' => $data['branch_name']], ['name' => ['required', 'string', 'max:255', 'not_in:-']])->validate();
                        $newBranchName = trim($data['branch_name']);
                    } elseif ($matches->count() === 1) {
                        $rowBranchId = $matches->first()->id;
                    } else {
                        throw ValidationException::withMessages(['branch_name' => 'Cabang akun "'.($data['branch_name'] ?? '').'" tidak ditemukan, ambigu, atau tidak diizinkan.']);
                    }
                    if ($branchId !== null && $rowBranchId !== $branchId) {
                        $report['skipped']++;

                        continue;
                    }
                }
                foreach (['pillar' => 'Edukasi/Tips', 'format' => 'Reels/Shorts', 'status' => 'draft'] as $key => $default) {
                    $data[$key] ??= $default;
                }
                $rules = [];
                foreach (ModuleRegistry::definition('posts')['fields'] as $key => $field) {
                    if ($key === 'branch_id') {
                        continue;
                    }
                    $rules[$key] = [$field['required'] ? 'required' : 'nullable'];
                    if (in_array($field['type'], ['date', 'datetime-local'])) {
                        if (isset($data[$key]) && is_numeric($data[$key])) {
                            $data[$key] = Date::excelToDateTimeObject((float) $data[$key])->format($field['type'] === 'date' ? 'Y-m-d' : 'Y-m-d H:i');
                        }
                        $rules[$key][] = 'date_format:'.($field['type'] === 'date' ? 'Y-m-d' : 'Y-m-d H:i');
                    } elseif ($field['type'] === 'select') {
                        $rules[$key][] = Rule::in($field['options']);
                    } else {
                        $rules[$key][] = 'string';
                        $rules[$key][] = $field['type'] === 'textarea' ? 'max:20000' : 'max:255';
                        if ($field['type'] === 'url') {
                            $rules[$key][] = 'url:http,https';
                        }
                    }
                }
                if (in_array($data['status'], ['scheduled', 'posted', 'delayed'])) {
                    $rules['scheduled_at'][0] = 'required';
                }
                foreach (array_merge(self::METRICS, ['before_views', 'before_likes']) as $metric) {
                    $rules[$metric] = ['nullable', 'integer', 'min:0', 'max:1000000000000'];
                }
                $valid = Validator::make($data, $rules)->validate();
                if (! empty($valid['published_url']) && Post::withTrashed()->where('workspace_id', $workspaceId)->where('published_url', $valid['published_url'])->exists()) {
                    $report['skipped']++;

                    continue;
                }
                $before = ['views' => $valid['before_views'] ?? null, 'likes' => $valid['before_likes'] ?? null];
                unset($valid['before_views'], $valid['before_likes']);
                $metrics = array_intersect_key($valid, array_flip(self::METRICS));
                $content = array_diff_key($valid, array_flip(self::METRICS));
                if (! empty($content['scheduled_at'])) {
                    $content['scheduled_at'] = CarbonImmutable::createFromFormat('!Y-m-d H:i', $content['scheduled_at'], 'Asia/Jakarta')->utc();
                }
                if ($cbm && Post::withTrashed()->where('workspace_id', $workspaceId)->where('branch_id', $rowBranchId)
                    ->where('title', $content['title'])->where('platform', $content['platform'])
                    ->where('scheduled_at', $content['scheduled_at'] ?? null)->exists()) {
                    $report['skipped']++;

                    continue;
                }
                if ($content['platform'] === 'TikTok' && preg_match('~^https://(?:www\.)?tiktok\.com/@[^/]+/video/([0-9]{1,30})(?:[/?].*)?$~', $content['published_url'] ?? '', $match)) {
                    $content['external_id'] = $match[1];
                }
                $createdBranch = null;
                DB::transaction(function () use ($content, $metrics, $before, $workspaceId, $rowBranchId, $newBranchName, &$createdBranch) {
                    if ($newBranchName !== null) {
                        $createdBranch = Branch::create([
                            'workspace_id' => $workspaceId, 'name' => $newBranchName,
                            'code' => strtoupper(substr(Str::slug($newBranchName), 0, 80)).'-'.Str::uuid(),
                            'status' => 'active',
                        ]);
                        $rowBranchId = $createdBranch->id;
                        if (app(WorkspaceContext::class)->role() === 'manager') {
                            auth()->user()->branches()->syncWithoutDetaching([$rowBranchId]);
                        }
                    }
                    $post = Post::create($content + ['workspace_id' => $workspaceId, 'branch_id' => $rowBranchId]);
                    if (array_filter($before, fn ($value) => $value !== null)) {
                        $post->snapshots()->create($before + ['source' => 'excel_before_booster', 'recorded_at' => now()->subSecond()]);
                    }
                    if (array_filter($metrics, fn ($value) => $value !== null)) {
                        $post->snapshots()->create($metrics + ['source' => 'excel', 'recorded_at' => now()]);
                    }
                });
                if ($createdBranch) {
                    $branches->push($createdBranch);
                    $report['branches_created']++;
                }
                $report['imported']++;
            } catch (ValidationException $exception) {
                $report['failed']++;
                if (count($report['errors']) < 50) {
                    $report['errors'][] = ['row' => $index + ($cbm ? 1 : 2), 'message' => implode(' ', $exception->validator->errors()->all())];
                }
            }
        }

        return $report;
    }
}

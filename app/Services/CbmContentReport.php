<?php

namespace App\Services;

class CbmContentReport
{
    public function normalize(array $rows): ?array
    {
        $headerIndex = null;
        foreach (array_slice($rows, 0, 5, true) as $index => $row) {
            if (in_array('judul konten', array_map($this->normalizeLabel(...), $row), true)) {
                $headerIndex = $index;
                break;
            }
        }
        if ($headerIndex === null) {
            return null;
        }
        $labels = array_map($this->normalizeLabel(...), $rows[$headerIndex]);
        $mapping = [
            'judul konten' => 'title', 'tanggal selesai edit' => 'video_edit_finished_on',
            'akun tiktok' => 'branch_name', 'akun' => 'branch_name',
            'tanggal upload tiktok' => 'scheduled_at', 'on schedule' => 'scheduled_at',
            'editor' => 'creator', 'bahan mentah darimana' => 'material', 'bahan mentah' => 'material',
            'jenis booster' => 'booster_type', 'nominal booster' => 'booster_budget',
            'asal dana booster' => 'booster_funding',
        ];
        $headers = array_merge(['title', 'platform', 'pillar', 'format', 'status', 'scheduled_at', 'video_edit_finished_on', 'creator', 'caption', 'branch_name', 'views', 'likes'], ['before_views', 'before_likes']);
        $converted = [];
        foreach (array_slice($rows, $headerIndex + 1, null, true) as $rowNumber => $row) {
            $data = [];
            $metrics = ['view' => [], 'like' => []];
            foreach ($labels as $column => $label) {
                $value = $row[$column] ?? null;
                if (isset($mapping[$label])) {
                    $data[$mapping[$label]] = is_string($value) ? trim($value) : $value;
                }
                if (isset($metrics[$label])) {
                    $metrics[$label][] = $value;
                }
            }
            if (empty($data['title'])) {
                continue;
            }
            $data['platform'] = 'TikTok';
            $data['pillar'] = 'Edukasi/Tips';
            $data['format'] = 'Reels/Shorts';
            $data['status'] = empty($data['scheduled_at']) ? 'draft' : (in_array('tanggal upload tiktok', $labels, true) ? 'posted' : 'scheduled');
            $notes = [];
            foreach (['material' => 'Bahan mentah', 'booster_type' => 'Jenis booster', 'booster_budget' => 'Nominal booster', 'booster_funding' => 'Asal dana booster'] as $key => $label) {
                if (isset($data[$key]) && $data[$key] !== '' && $data[$key] !== '-') {
                    $notes[] = $label.': '.$data[$key];
                }
            }
            $creator = strtoupper($data['creator'] ?? '');
            if (in_array($creator, ModuleRegistry::definition('posts')['fields']['creator']['options'], true)) {
                $data['creator'] = $creator;
            } else {
                if ($creator !== '' && $creator !== '-') {
                    $notes[] = 'Editor laporan: '.$data['creator'];
                }
                $data['creator'] = null;
            }
            $data['caption'] = implode("\n", $notes) ?: null;
            foreach (['view' => 'views', 'like' => 'likes'] as $label => $key) {
                $first = $this->metric($metrics[$label][0] ?? null);
                $second = $this->metric($metrics[$label][1] ?? null);
                $data[$key] = $second ?? $first;
                $data['before_'.$key] = count($metrics[$label]) > 1 && $second !== null ? $first : null;
            }
            $converted[$rowNumber] = array_map(fn ($header) => $data[$header] ?? null, $headers);
        }

        return ['headers' => $headers, 'rows' => $converted];
    }

    private function normalizeLabel(mixed $value): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $value)));
    }

    private function metric(mixed $value): mixed
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }
        if (is_numeric($value)) {
            return $value;
        }
        $value = mb_strtolower(trim((string) $value));
        if (preg_match('/^([0-9]+(?:[,.][0-9]+)?)\s*(rb|ribu|k|jt|juta|m)$/', $value, $match)) {
            return (int) round((float) str_replace(',', '.', $match[1]) * (in_array($match[2], ['jt', 'juta', 'm']) ? 1000000 : 1000));
        }
        if (preg_match('/^[0-9]{1,3}(?:[.,][0-9]{3})+$/', $value)) {
            return str_replace(['.', ','], '', $value);
        }

        return $value;
    }
}

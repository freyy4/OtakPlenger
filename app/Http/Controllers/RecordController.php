<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordRequest;
use App\Jobs\SyncPostMetrics;
use App\Models\Branch;
use App\Models\Idea;
use App\Models\Post;
use App\Services\ModuleRegistry;
use App\Services\RecordQuery;
use App\Services\TikTokUrl;
use App\Services\WorkspaceContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RecordController extends Controller
{
    public function index(Request $r, string $module, RecordQuery $queries)
    {
        $def = ModuleRegistry::definition($module);
        $sort = in_array($r->sort, ['title', 'status', $def['date']]) && ($r->sort !== 'title' || $module !== 'branches') ? $r->sort : $def['date'];
        $query = $queries->get($module, $r);
        if ($module === 'ideas') {
            $query->withCount('votes');
        }
        $pageSizes = [10, 20, 50, 100, 250, 500, 1000];
        $perPage = filter_var($r->query('per_page'), FILTER_VALIDATE_INT);
        $perPage = in_array($perPage, $pageSizes, true) ? $perPage : 20;
        $records = $query->orderBy($sort, $r->direction === 'asc' ? 'asc' : 'desc')->orderByDesc('id')->paginate($perPage)->withQueryString();

        return view('kontenpro.records', compact('module', 'def', 'records', 'pageSizes') + ['branches' => Branch::visibleTo($r->user())->get()]);
    }

    public function form(Request $r, string $module, ?string $record = null)
    {
        $model = ModuleRegistry::model($module);
        $item = $record ? $model::visibleTo($r->user())->findOrFail($record) : new $model;
        Gate::authorize($record ? 'update' : 'create', $record ? $item : $model);

        return view('kontenpro.form', ['module' => $module, 'def' => ModuleRegistry::definition($module), 'item' => $item, 'branches' => Branch::withTrashed()->visibleTo($r->user())->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('id', $item->branch_id))->get(), 'posts' => Post::visibleTo($r->user())->get()]);
    }

    public function save(RecordRequest $r, string $module, ?string $record = null)
    {
        $model = ModuleRegistry::model($module);
        $item = $record ? $model::visibleTo($r->user())->findOrFail($record) : new $model;
        Gate::authorize($record ? 'update' : 'create', $record ? $item : $model);
        $data = $r->validated();
        unset($data['asset']);
        if ($module === 'posts' && $data['platform'] === 'TikTok' && ! empty($data['published_url'])) {
            $data['external_id'] = app(TikTokUrl::class)->videoId($data['published_url']);
        } elseif ($module === 'posts' && ($item->platform === 'TikTok' || $data['platform'] === 'TikTok')) {
            $data['external_id'] = null;
        }
        foreach (ModuleRegistry::definition($module)['fields'] as $name => $field) {
            if ($field['type'] === 'datetime-local' && ! empty($data[$name])) {
                $data[$name] = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data[$name], 'Asia/Jakarta')->seconds(0)->utc();
            }
        }
        $path = null;
        if ($module === 'posts' && (($data['external_id'] ?? $item->external_id) !== $item->external_id || $data['platform'] !== $item->platform)) {
            $data['tiktok_uploaded_at'] = null;
            $data['auto_refresh_attempted_at'] = null;
            $data['synced_at'] = null;
        }
        if ($r->hasFile('asset')) {
            $path = $r->file('asset')->store('kontenpro/'.app(WorkspaceContext::class)->id(), 'local');
            if (! $path) {
                throw ValidationException::withMessages(['asset' => 'Aset gagal disimpan. Silakan coba lagi.']);
            }
            $data['asset_path'] = $path;
        }
        try {
            DB::transaction(function () use ($item, $data, $module, $record, $r) {
                $item->fill($data);
                $item->workspace_id = app(WorkspaceContext::class)->id();
                $item->save();
                if ($module === 'branches' && ! $record && app(WorkspaceContext::class)->role() === 'manager') {
                    $r->user()->branches()->syncWithoutDetaching([$item->id]);
                }
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        if ($module === 'posts' && $item->platform === 'TikTok' && $item->external_id) {
            if (config('services.tiktok.provider') === 'apify' && ! $item->wasRecentlyCreated && ! $item->wasChanged(['external_id', 'platform', 'branch_id'])) {
                return redirect()->route('records.edit', [$module, $item->id])->with('success', 'Data berhasil disimpan. Klik Ambil data terbaru untuk memperbarui performa melalui Apify.');
            }
            if (! in_array(app(WorkspaceContext::class)->role(), ['admin', 'manager'])) {
                return redirect()->route('records.edit', [$module, $item->id])->with('success', 'Data berhasil disimpan. Minta admin atau manager menyinkronkan performa TikTok.');
            }
            try {
                SyncPostMetrics::dispatch($item->id);
            } catch (\Throwable) {
                $item->update(['sync_error' => 'Pengambilan performa belum berhasil. Coba sinkronkan kembali.']);
            }

            return redirect()->route('records.edit', [$module, $item->id])->with('success', 'Data berhasil disimpan. Pengambilan performa TikTok diproses; muat ulang halaman untuk melihat hasil terbaru.');
        }

        return redirect()->route('records.index', $module)->with('success', 'Data berhasil disimpan.');
    }

    public function destroy(Request $r, string $module, string $record)
    {
        $model = ModuleRegistry::model($module);
        $item = $model::visibleTo($r->user())->findOrFail($record);
        Gate::authorize('delete', $item);
        $item->delete();

        return back()->with('success', 'Data diarsipkan. Riwayat tetap tersimpan.');
    }

    public function duplicate(Request $r, Post $post)
    {
        Gate::authorize('update', $post);
        $copy = $post->replicate(['external_id', 'published_url', 'synced_at', 'sync_error', 'tiktok_uploaded_at', 'auto_refresh_attempted_at']);
        $copy->title = $post->title.' (salinan)';
        $copy->status = 'draft';
        $copy->save();

        return redirect()->route('records.edit', ['posts', $copy->id])->with('success', 'Draft salinan dibuat.');
    }

    public function vote(Request $r, Idea $idea)
    {
        Gate::authorize('view', $idea);
        DB::table('idea_votes')->insertOrIgnore(['idea_id' => $idea->id, 'user_id' => $r->user()->id]);

        return back()->with('success', 'Vote tersimpan.');
    }

    public function stage(Request $r, Idea $idea)
    {
        Gate::authorize('update', $idea);
        $data = $r->validate(['status' => 'required|in:brainstorm,scripting,production,ready']);
        $idea->update($data);

        return back()->with('success', 'Tahap diperbarui.');
    }

    public function convert(Request $r, Idea $idea)
    {
        Gate::authorize('update', $idea);
        $post = DB::transaction(function () use ($idea) {
            $idea = Idea::lockForUpdate()->findOrFail($idea->id);
            if ($idea->converted_post_id) {
                return Post::findOrFail($idea->converted_post_id);
            }
            $post = Post::create(['workspace_id' => $idea->workspace_id, 'branch_id' => $idea->branch_id, 'title' => $idea->title, 'platform' => $idea->platform, 'pillar' => $idea->pillar, 'creator' => $idea->creator, 'caption' => implode("\n\n", array_filter([$idea->hook, $idea->concept, $idea->cta])), 'format' => 'Reels/Shorts', 'status' => 'draft']);
            $idea->update(['converted_post_id' => $post->id]);

            return $post;
        });

        return redirect()->route('records.edit', ['posts', $post->id])->with('success', 'Ide dikonversi ke draft; ide asli tetap tersimpan.');
    }

    public function asset(Post $post)
    {
        Gate::authorize('view', $post);
        abort_unless($post->asset_path && Storage::disk('local')->exists($post->asset_path), 404);

        return Storage::disk('local')->download($post->asset_path);
    }
}

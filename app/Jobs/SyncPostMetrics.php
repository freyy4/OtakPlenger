<?php

namespace App\Jobs;

use App\Exceptions\ApifyException;
use App\Models\Post;
use App\Models\SocialConnection;
use App\Services\ApifyTikTok;
use App\Services\SocialApi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class SyncPostMetrics implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 120;

    public bool $automatic = false;

    public function __construct(public int $postId, bool $automatic = false)
    {
        $this->automatic = $automatic;
    }

    public function backoff(): array
    {
        return [60, 180, 600, 1800];
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('post-metrics-'.$this->postId))->expireAfter(150)->releaseAfter(30)];
    }

    public function handle(SocialApi $api): void
    {
        $post = Post::find($this->postId);
        if (! $post || ! $post->external_id || ! in_array($post->platform, ['TikTok', 'Instagram'])) {
            return;
        }
        if ($post->platform === 'TikTok' && config('services.tiktok.provider') === 'apify') {
            if ($this->automatic && ! Post::dueForTikTokRefresh()->whereKey($post->id)->exists()) {
                return;
            }
            if ($post->synced_at?->gt(now()->subMinute()) && $post->updated_at->lte($post->synced_at)) {
                return;
            }
            try {
                $post->update(['auto_refresh_attempted_at' => now()]);
                $metrics = app(ApifyTikTok::class)->metrics($post);
                $uploadedAt = $metrics['uploaded_at'];
                unset($metrics['uploaded_at']);
                DB::transaction(function () use ($post, $metrics, $uploadedAt) {
                    $current = Post::lockForUpdate()->find($post->id);
                    if (! $current || $current->external_id !== $post->external_id || $current->platform !== 'TikTok' || $current->branch_id !== $post->branch_id) {
                        return;
                    }
                    $current->snapshots()->create($metrics + ['source' => 'apify:tiktok', 'recorded_at' => now()]);
                    $current->update(['synced_at' => now(), 'sync_error' => null, 'tiktok_uploaded_at' => $uploadedAt ?? $current->tiktok_uploaded_at]);
                });
            } catch (\Throwable $e) {
                // Do not automatically start another billable Actor run after a failure.
                $message = $e instanceof ApifyException ? $e->getMessage() : 'Scraping Apify gagal. Periksa link video dan status run di Apify.';
                Post::whereKey($post->id)->where('external_id', $post->external_id)->update(['sync_error' => $message]);
            }

            return;
        }
        $c = SocialConnection::where('workspace_id', $post->workspace_id)->where('branch_id', $post->branch_id)->where('platform', strtolower($post->platform))->first();
        if (! $c) {
            $post->update(['sync_error' => 'Belum ada akun terhubung.']);

            return;
        }
        $key = 'social-sync:'.$c->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            $this->release(60);

            return;
        }
        RateLimiter::hit($key, 60);
        try {
            Cache::lock('social-connection:'.$c->id, 110)->block(5, function () use ($api, $c, $post) {
                $c->refresh();
                $metrics = $api->metrics($c, $post);
                foreach ($metrics as $value) {
                    if ($value !== null && (! is_numeric($value) || $value < 0)) {
                        throw new \RuntimeException('Metrik platform tidak valid.');
                    }
                }
                DB::transaction(function () use ($post, $c, $metrics) {
                    $post->snapshots()->create($metrics + ['source' => 'api:'.$c->platform, 'recorded_at' => now()]);
                    $post->update(['synced_at' => now(), 'sync_error' => null]);
                    $c->update(['synced_at' => now(), 'last_error' => null]);
                });
            });
        } catch (\Throwable $e) {
            $message = 'Sinkronisasi gagal. Periksa izin, ID posting, atau hubungkan ulang akun.';
            $post->update(['sync_error' => $message]);
            $c->update(['last_error' => $message]);
            throw new \RuntimeException($message);
        }
    }

    public function failed(?\Throwable $e): void
    {
        Post::whereKey($this->postId)->update(['sync_error' => 'Sinkronisasi gagal setelah percobaan ulang. Data terakhir dipertahankan.']);
    }
}

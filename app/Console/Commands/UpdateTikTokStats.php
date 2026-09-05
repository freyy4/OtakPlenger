<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Content;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UpdateTikTokStats extends Command
{
    /**
     * Nama perintah artisan yang dipanggil
     */
    protected $signature = 'tiktok:update-stats';

    /**
     * Deskripsi command
     */
    protected $description = 'Memperbarui statistik TikTok (views, likes, comments, shares) secara otomatis';

    /**
     * Eksekusi logika cron job
     */
    public function handle()
    {
        // Ambil semua konten yang statusnya ter-upload dan memiliki link TikTok
        $contents = Content::where('is_uploaded', true)
            ->whereNotNull('tiktok_link')
            ->where('tiktok_link', '!=', '')
            ->get();

        $this->info("Memulai update statistik untuk {$contents->count()} konten...");

        foreach ($contents as $content) {
            try {
                // Scraping data dari API TikWM
                $response = Http::timeout(10)->get('https://www.tikwm.com/api/', [
                    'url' => $content->tiktok_link
                ]);

                if ($response->successful() && isset($response->json()['data'])) {
                    $data = $response->json()['data'];

                    $content->update([
                        'tiktok_views'    => $data['play_count'] ?? $content->tiktok_views,
                        'tiktok_likes'    => $data['digg_count'] ?? $content->tiktok_likes,
                        'tiktok_comments' => $data['comment_count'] ?? $content->tiktok_comments,
                        'tiktok_shares'   => $data['share_count'] ?? $content->tiktok_shares,
                    ]);

                    $this->info("Berhasil update: ID {$content->id} - {$content->title}");
                }
                
                // Jeda 1 detik antar-request agar tidak terkena rate limit / IP block
                sleep(1);

            } catch (\Exception $e) {
                Log::error("Gagal update TikTok Stats ID {$content->id}: " . $e->getMessage());
                $this->error("Gagal update ID {$content->id}");
            }
        }

        $this->info('Pembaruan statistik TikTok selesai!');
    }
}
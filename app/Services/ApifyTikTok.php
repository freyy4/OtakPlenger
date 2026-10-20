<?php

namespace App\Services;

use App\Exceptions\ApifyException;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

class ApifyTikTok
{
    public function configured(): bool
    {
        return filled(config('services.apify.token'));
    }

    public function metrics(Post $post): array
    {
        if (! $this->configured()) {
            throw new ApifyException('Token Apify belum dikonfigurasi. Isi APIFY_API_TOKEN di server.');
        }
        if (! $post->published_url || app(TikTokUrl::class)->videoId($post->published_url) !== $post->external_id) {
            throw new ApifyException('Simpan kembali URL video TikTok yang valid sebelum scraping.');
        }
        try {
            $response = Http::withToken(config('services.apify.token'))->acceptJson()
                ->connectTimeout(5)->timeout(100)->withoutRedirecting()
                ->post('https://api.apify.com/v2/acts/clockworks~tiktok-scraper/run-sync-get-dataset-items?timeout=90', [
                    'postURLs' => [$post->published_url],
                    'resultsPerPage' => 1,
                    'scrapeRelatedVideos' => false,
                    'shouldDownloadVideos' => false,
                    'shouldDownloadCovers' => false,
                    'shouldDownloadSubtitles' => false,
                    'shouldDownloadSlideshowImages' => false,
                ]);
        } catch (\Throwable) {
            throw new ApifyException('Apify belum mengembalikan hasil. Periksa Runs di Apify sebelum mencoba lagi.');
        }
        if (! $response->successful()) {
            throw new ApifyException(match ($response->status()) {
                401, 403 => 'Token Apify tidak valid atau tidak punya akses Actor.',
                402 => 'Kredit Apify tidak mencukupi. Periksa billing Apify.',
                408 => 'Scraping Apify melewati batas waktu. Periksa Runs di Apify sebelum mencoba lagi.',
                429 => 'Batas permintaan Apify tercapai. Coba lagi nanti.',
                default => 'Scraping Apify gagal. Periksa status run dan kredit di Apify.',
            });
        }
        $items = $response->json();
        if (! is_array($items) || ! array_is_list($items)) {
            throw new ApifyException('Format hasil Apify tidak valid.');
        }
        $video = collect($items)->first(fn ($row) => is_array($row) && (string) ($row['id'] ?? '') === $post->external_id);
        if (! $video || ! empty($video['error'])) {
            throw new ApifyException('Video tidak ditemukan oleh Apify. Pastikan video publik dan link masih aktif.');
        }
        $metrics = ['clicks' => null];
        foreach (['views' => 'playCount', 'likes' => 'diggCount', 'comments' => 'commentCount', 'shares' => 'shareCount', 'saves' => 'collectCount'] as $name => $field) {
            $value = $video[$field] ?? null;
            if ($value !== null && ((! is_int($value) && ! (is_string($value) && ctype_digit($value))) || $value < 0 || $value > 1000000000000)) {
                throw new ApifyException('Nilai metrik Apify tidak valid.');
            }
            $metrics[$name] = $value === null ? null : (int) $value;
        }
        if (count(array_filter($metrics, fn ($value) => $value !== null)) === 0) {
            throw new ApifyException('Apify tidak mengembalikan metrik video.');
        }

        $uploadedAt = null;
        try {
            if (isset($video['createTime']) && is_numeric($video['createTime'])) {
                $uploadedAt = CarbonImmutable::createFromTimestampUTC($video['createTime']);
            } elseif (! empty($video['createTimeISO'])) {
                $uploadedAt = CarbonImmutable::parse($video['createTimeISO'])->utc();
            }
            if ($uploadedAt && ($uploadedAt->isFuture() || $uploadedAt->year < 2016)) {
                $uploadedAt = null;
            }
        } catch (\Throwable) {
            $uploadedAt = null;
        }

        return $metrics + ['uploaded_at' => $uploadedAt];
    }
}

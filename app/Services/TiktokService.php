<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TikTokService
{
    protected string $clientKey;
    protected string $clientSecret;

    public function __construct()
    {
        $this->clientKey = config('services.tiktok.client_id');
        // FIX 1: Gunakan client_secret, bukan redirect
        $this->clientSecret = config('services.tiktok.client_secret'); 
    }

    /**
     * Ambil Client Access Token
     */
    public function getAccessToken(): ?string
    {
        // FIX 2: Jangan cache jika hasilnya null
        if (Cache::has('tiktok_client_access_token')) {
            return Cache::get('tiktok_client_access_token');
        }

        $response = Http::asForm()->post('https://open.tiktokapis.com/v2/oauth/token/', [
            'client_key'    => $this->clientKey,
            'client_secret' => $this->clientSecret,
            'grant_type'    => 'client_credentials',
        ]);

        if ($response->successful() && $response->json('access_token')) {
            $token = $response->json('access_token');
            $expiresIn = $response->json('expires_in', 7200) - 200; // Safe buffer
            
            Cache::put('tiktok_client_access_token', $token, $expiresIn);
            return $token;
        }

        Log::error('TikTok OAuth Failed: ' . $response->body());
        return null;
    }

    /**
     * Ambil Statistik Video berdasarkan Video ID
     */
    public function getVideoMetrics(string $videoId): array
    {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            return ['views' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0];
        }

        // FIX 3: Gunakan endpoint https://open.tiktokapis.com/v2/video/query/ 
        // dan field 'play_count' (bukan 'view_count')
        $response = Http::withToken($accessToken)
            ->post('https://open.tiktokapis.com/v2/video/query/', [
                'filters' => [
                    'video_ids' => [$videoId]
                ],
                'fields' => ['id', 'title', 'like_count', 'comment_count', 'share_count', 'play_count']
            ]);

        if ($response->successful()) {
            $data = $response->json('data.videos.0');
            
            if ($data) {
                return [
                    'views'    => $data['play_count'] ?? 0,
                    'likes'    => $data['like_count'] ?? 0,
                    'comments' => $data['comment_count'] ?? 0,
                    'shares'   => $data['share_count'] ?? 0,
                ];
            }
        }

        Log::error("TikTok Video Query Failed for ID {$videoId}: " . $response->body());
        return ['views' => 0, 'likes' => 0, 'comments' => 0, 'shares' => 0];
    }
}
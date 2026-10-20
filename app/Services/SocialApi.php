<?php

namespace App\Services;

use App\Models\Post;
use App\Models\SocialConnection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SocialApi
{
    public function configured(string $platform): bool
    {
        return (bool) (config("services.$platform.client_id") && config("services.$platform.client_secret") && ($platform !== 'instagram' || config('services.instagram.version')));
    }

    public function redirectUri(string $platform): string
    {
        if ($platform === 'tiktok' && filled(config('services.tiktok.redirect_uri'))) {
            return trim(config('services.tiktok.redirect_uri'));
        }

        return route('social.callback', $platform);
    }

    public function authorizeUrl(string $platform, string $state): string
    {
        $base = $platform === 'tiktok' ? 'https://www.tiktok.com/v2/auth/authorize/' : 'https://www.instagram.com/oauth/authorize';

        return $base.'?'.http_build_query([($platform === 'tiktok' ? 'client_key' : 'client_id') => config("services.$platform.client_id"), 'redirect_uri' => $this->redirectUri($platform), 'response_type' => 'code', 'scope' => $platform === 'tiktok' ? 'user.info.basic,video.list' : 'instagram_business_basic,instagram_business_manage_insights', 'state' => $state]);
    }

    private function data($response): array
    {
        if (! $response->successful() || $response->json('error.code', 'ok') !== 'ok' || (is_string($response->json('error')) && $response->json('error'))) {
            throw new RuntimeException('Platform menolak permintaan. Periksa izin atau hubungkan ulang akun.');
        }
        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Respons platform tidak valid.');
        }

        return $data;
    }

    public function exchange(string $platform, string $code): array
    {
        if ($platform === 'tiktok') {
            $data = $this->data(Http::asForm()->connectTimeout(10)->timeout(30)->post('https://open.tiktokapis.com/v2/oauth/token/', ['client_key' => config('services.tiktok.client_id'), 'client_secret' => config('services.tiktok.client_secret'), 'code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => $this->redirectUri($platform)]));
            if (empty($data['open_id']) || empty($data['access_token']) || empty($data['expires_in'])) {
                throw new RuntimeException('Token TikTok tidak lengkap.');
            }

            return ['external_user_id' => $data['open_id'], 'access_token' => $data['access_token'], 'refresh_token' => $data['refresh_token'] ?? null, 'expires_at' => now()->addSeconds($data['expires_in'])];
        }
        $short = $this->data(Http::asForm()->connectTimeout(10)->timeout(30)->post('https://api.instagram.com/oauth/access_token', ['client_id' => config('services.instagram.client_id'), 'client_secret' => config('services.instagram.client_secret'), 'grant_type' => 'authorization_code', 'redirect_uri' => $this->redirectUri($platform), 'code' => $code]));
        if (empty($short['access_token']) || empty($short['user_id'])) {
            throw new RuntimeException('Token Instagram tidak lengkap.');
        }
        $long = $this->data(Http::connectTimeout(10)->timeout(30)->get('https://graph.instagram.com/access_token', ['grant_type' => 'ig_exchange_token', 'client_secret' => config('services.instagram.client_secret'), 'access_token' => $short['access_token']]));
        if (empty($long['access_token']) || empty($long['expires_in'])) {
            throw new RuntimeException('Token Instagram tidak lengkap.');
        }

        return ['external_user_id' => (string) $short['user_id'], 'access_token' => $long['access_token'], 'refresh_token' => null, 'expires_at' => now()->addSeconds($long['expires_in'])];
    }

    public function refresh(SocialConnection $connection): void
    {
        if ($connection->expires_at->gt(now()->addDay())) {
            return;
        }
        if ($connection->platform === 'tiktok') {
            if (! $connection->refresh_token) {
                throw new RuntimeException('Token kedaluwarsa. Hubungkan ulang akun.');
            }
            $data = $this->data(Http::asForm()->connectTimeout(10)->timeout(30)->post('https://open.tiktokapis.com/v2/oauth/token/', ['client_key' => config('services.tiktok.client_id'), 'client_secret' => config('services.tiktok.client_secret'), 'grant_type' => 'refresh_token', 'refresh_token' => $connection->refresh_token]));
        } else {
            if ($connection->expires_at->isPast()) {
                throw new RuntimeException('Token kedaluwarsa. Hubungkan ulang akun.');
            }
            $data = $this->data(Http::connectTimeout(10)->timeout(30)->get('https://graph.instagram.com/refresh_access_token', ['grant_type' => 'ig_refresh_token', 'access_token' => $connection->access_token]));
        }
        if (empty($data['access_token']) || empty($data['expires_in'])) {
            throw new RuntimeException('Pembaruan token gagal.');
        }
        $connection->update(['access_token' => $data['access_token'], 'refresh_token' => $data['refresh_token'] ?? $connection->refresh_token, 'expires_at' => now()->addSeconds($data['expires_in'])]);
    }

    public function metrics(SocialConnection $connection, Post $post): array
    {
        $this->refresh($connection);
        if ($connection->platform === 'tiktok') {
            $data = $this->data(Http::withToken($connection->access_token)->connectTimeout(10)->timeout(30)->post('https://open.tiktokapis.com/v2/video/query/?fields=id,view_count,like_count,comment_count,share_count', ['filters' => ['video_ids' => [$post->external_id]]]));
            $video = collect(data_get($data, 'data.videos', []))->firstWhere('id', $post->external_id);
            if (! $video) {
                throw new RuntimeException('Posting tidak ditemukan pada akun terhubung.');
            }

            return ['views' => $video['view_count'] ?? null, 'likes' => $video['like_count'] ?? null, 'comments' => $video['comment_count'] ?? null, 'shares' => $video['share_count'] ?? null, 'saves' => null, 'clicks' => null];
        }
        $base = 'https://graph.instagram.com/'.config('services.instagram.version');
        $client = Http::withToken($connection->access_token)->connectTimeout(10)->timeout(30);
        $media = $this->data($client->get($base.'/'.rawurlencode($post->external_id), ['fields' => 'id,owner,like_count,comments_count']));
        if ((string) data_get($media, 'owner.id') !== (string) $connection->external_user_id) {
            throw new RuntimeException('Posting bukan milik akun terhubung.');
        }
        $data = $this->data($client->get($base.'/'.rawurlencode($post->external_id).'/insights', ['metric' => 'views,shares,saved']));
        $metrics = collect($data['data'] ?? [])->mapWithKeys(fn ($m) => [$m['name'] => data_get($m, 'values.0.value', data_get($m, 'total_value.value'))]);

        return ['views' => $metrics->get('views'), 'likes' => $media['like_count'] ?? null, 'comments' => $media['comments_count'] ?? null, 'shares' => $metrics->get('shares'), 'saves' => $metrics->get('saved'), 'clicks' => null];
    }

    public function revoke(SocialConnection $c): void
    {
        if ($c->platform === 'tiktok') {
            $this->data(Http::asForm()->timeout(30)->post('https://open.tiktokapis.com/v2/oauth/revoke/', ['client_key' => config('services.tiktok.client_id'), 'client_secret' => config('services.tiktok.client_secret'), 'token' => $c->access_token]));
        } else {
            $this->data(Http::withToken($c->access_token)->timeout(30)->delete('https://graph.instagram.com/'.config('services.instagram.version').'/'.$c->external_user_id.'/permissions'));
        }
    }
}

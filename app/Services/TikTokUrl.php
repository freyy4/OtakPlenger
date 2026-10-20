<?php

namespace App\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class TikTokUrl
{
    public function videoId(string $url): string
    {
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $parts = parse_url($url);
            if (! $parts || ($parts['scheme'] ?? '') !== 'https'
                || ! in_array(strtolower($parts['host'] ?? ''), ['tiktok.com', 'www.tiktok.com', 'm.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com'], true)
                || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
                break;
            }
            $path = $parts['path'] ?? '';
            if (preg_match('~^/@[^/]+/video/([0-9]{1,30})/?$~', $path, $matches)) {
                return $matches[1];
            }
            // Only resolve TikTok share links; validate every redirect before requesting it.
            if (! in_array(strtolower($parts['host']), ['vm.tiktok.com', 'vt.tiktok.com'], true)
                && ! str_starts_with($path, '/t/')) {
                break;
            }
            try {
                $response = Http::connectTimeout(3)->timeout(5)->withoutRedirecting()->head($url);
                if (! $response->redirect() || ! $response->header('Location')) {
                    break;
                }
                $url = (string) UriResolver::resolve(new Uri($url), new Uri($response->header('Location')));
            } catch (\Throwable) {
                break;
            }
        }

        throw ValidationException::withMessages([
            'published_url' => 'Link video TikTok tidak valid atau link pendek belum bisa dibaca. Gunakan URL lengkap https://www.tiktok.com/@username/video/ID.',
        ]);
    }
}

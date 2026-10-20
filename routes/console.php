<?php

use App\Jobs\SyncPostMetrics;
use App\Models\Post;
use App\Services\ApifyTikTok;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    Post::whereNotNull('external_id')->whereIn('platform', ['TikTok', 'Instagram'])->when(config('services.tiktok.provider') === 'apify', fn ($query) => $query->where('platform', '!=', 'TikTok'))->select('id')->chunkById(100, function ($posts) {
        foreach ($posts as $post) {
            SyncPostMetrics::dispatch($post->id);
        }
    });
})->name('kontenpro:sync-metrics')->hourly()->withoutOverlapping();

Artisan::command('kontenpro:refresh-tiktok', function () {
    if (config('services.tiktok.provider') !== 'apify' || ! app(ApifyTikTok::class)->configured()) {
        return;
    }
    Post::dueForTikTokRefresh()->select('id')->chunkById(100, function ($posts) {
        foreach ($posts as $post) {
            SyncPostMetrics::dispatch($post->id, automatic: true);
        }
    });
})->purpose('Refresh TikTok tiap jam selama 24 jam sejak upload');

Schedule::command('kontenpro:refresh-tiktok')->everyMinute()->withoutOverlapping();

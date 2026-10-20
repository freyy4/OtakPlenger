<?php

namespace App\Models;

class Post extends WorkspaceRecord
{
    protected $table = 'posts';

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'synced_at' => 'datetime', 'tiktok_uploaded_at' => 'datetime', 'auto_refresh_attempted_at' => 'datetime'];
    }

    public function scopeDueForTikTokRefresh($query)
    {
        return $query->where('platform', 'TikTok')->whereNotNull('external_id')->whereNotNull('published_url')
            ->where(function ($query) {
                $query->where(fn ($q) => $q->whereNull('tiktok_uploaded_at')->whereNull('auto_refresh_attempted_at'))
                    ->orWhere(fn ($q) => $q->where('tiktok_uploaded_at', '>', now()->subDay())->where('tiktok_uploaded_at', '<=', now())
                        ->where(fn ($q) => $q->whereNull('synced_at')->orWhere('synced_at', '<=', now()->subHour()))
                        ->where(fn ($q) => $q->whereNull('auto_refresh_attempted_at')->orWhere('auto_refresh_attempted_at', '<=', now()->subHour())));
            });
    }

    public function snapshots()
    {
        return $this->hasMany(MetricSnapshot::class);
    }

    public function latestSnapshot()
    {
        return $this->hasOne(MetricSnapshot::class)->ofMany(['recorded_at' => 'max', 'id' => 'max']);
    }
}

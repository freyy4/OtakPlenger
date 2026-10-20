<?php

namespace App\Services;

class Metrics
{
    public static function ratio($numerator, $denominator, float $multiplier = 1): ?float
    {
        return $numerator === null || $denominator === null || (float) $denominator <= 0 ? null : round((float) $numerator / (float) $denominator * $multiplier, 4);
    }

    public static function engagement($record): ?int
    {
        $fields = data_get($record, 'source') === 'api:tiktok' ? ['likes', 'comments', 'shares'] : ['likes', 'comments', 'shares', 'saves'];
        $values = collect($fields)->map(fn ($key) => data_get($record, $key));

        return $values->containsStrict(null) ? null : (int) $values->sum();
    }

    public static function content($record): array
    {
        $engagement = self::engagement($record);

        return ['engagement' => $engagement, 'engagement_rate' => self::ratio($engagement, data_get($record, 'views'), 100)];
    }

    public static function booster($record): array
    {
        $engagement = self::engagement($record);
        $spend = data_get($record, 'actual_spend');
        $baseline = data_get($record, 'baseline_engagement');

        return self::content($record) + ['cpc' => self::ratio($spend, data_get($record, 'clicks')), 'cpv' => self::ratio($spend, data_get($record, 'views')), 'cost_per_engagement' => self::ratio($spend, $engagement), 'engagement_growth' => self::ratio($engagement === null || $baseline === null ? null : $engagement - $baseline, $baseline, 100), 'roas' => self::ratio(data_get($record, 'revenue'), $spend)];
    }
}

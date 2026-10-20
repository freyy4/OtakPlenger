<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class RecordQuery
{
    public function get(string $module, Request $r)
    {
        $def = ModuleRegistry::definition($module);
        $model = ModuleRegistry::model($module);
        $q = $model::visibleTo($r->user());
        $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d'.($r->filled('from') ? '|after_or_equal:from' : ''), 'branch_id' => 'nullable|integer', 'q' => 'nullable|string|max:200', 'platform' => 'nullable|string|max:50', 'status' => 'nullable|string|max:30']);
        if ($r->filled('branch_id')) {
            $q->where($module === 'branches' ? 'id' : 'branch_id', $r->branch_id);
        }
        foreach (['platform', 'status'] as $field) {
            if (isset($def['fields'][$field]) && $r->filled($field)) {
                $value = $r->$field;
                if ($field === 'platform' && in_array($value, config('kontenpro.platforms'), true)) {
                    $values = [$value];
                    if ($module === 'lives') {
                        $values[] = $value.' Live';
                    } elseif ($module === 'boosters') {
                        $values[] = match ($value) {
                            'TikTok' => 'TikTok Promote',
                            'Instagram', 'Facebook' => 'Meta Ads',
                            'YouTube' => 'YouTube Ads',
                        };
                    }
                    $q->whereIn($field, $values);
                } else {
                    $q->where($field, $value);
                }
            }
        }
        if ($r->filled('q')) {
            $q->where($module === 'branches' ? 'name' : 'title', 'like', '%'.$r->q.'%');
        }
        foreach (['from' => 'startOfDay', 'to' => 'endOfDay'] as $key => $method) {
            if ($r->filled($key)) {
                $q->where($def['date'], $key === 'from' ? '>=' : '<=', CarbonImmutable::parse($r->$key, 'Asia/Jakarta')->$method()->utc());
            }
        }

        return $q;
    }
}

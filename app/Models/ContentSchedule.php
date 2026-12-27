<?php

namespace App\Models;

class ContentSchedule extends WorkspaceRecord
{
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'google_synced_at' => 'datetime',
        ];
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'editor_id');
    }
}

<?php

namespace App\Models;

class Booster extends WorkspaceRecord
{
    protected $table = 'boosters';

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'budget' => 'decimal:2', 'actual_spend' => 'decimal:2', 'revenue' => 'decimal:2'];
    }

    public function post()
    {
        return $this->belongsTo(Post::class)->withTrashed();
    }
}

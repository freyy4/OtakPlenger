<?php

namespace App\Models;

class LiveSession extends WorkspaceRecord
{
    protected $table = 'lives';

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'target_gmv' => 'decimal:2', 'actual_gmv' => 'decimal:2'];
    }
}

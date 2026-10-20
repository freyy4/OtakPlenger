<?php

namespace App\Models;

class Idea extends WorkspaceRecord
{
    protected $table = 'ideas';

    protected function casts(): array
    {
        return [];
    }

    public function votes()
    {
        return $this->belongsToMany(User::class, 'idea_votes');
    }
}

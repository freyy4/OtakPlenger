<?php

namespace App\Models;

class Branch extends WorkspaceRecord
{
    protected $table = 'branches';

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function ideas()
    {
        return $this->hasMany(Idea::class);
    }

    public function boosters()
    {
        return $this->hasMany(Booster::class);
    }

    public function lives()
    {
        return $this->hasMany(LiveSession::class);
    }

    protected function casts(): array
    {
        return ['monthly_budget' => 'decimal:2'];
    }
}

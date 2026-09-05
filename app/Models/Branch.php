<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $table = 'branches';

    protected $fillable = [
        'name',
        'tiktok_username',
        'tiktok_profile_url',
    ];

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function liveBoosters(): HasMany
    {
        return $this->hasMany(LiveBooster::class);
    }
    
    public function users()
    {
        return $this->belongsToMany(User::class, 'branch_user')->withTimestamps();
    }
    
    public function contentBoosters()
    {
        return $this->hasManyThrough(ContentBooster::class, Content::class);
    }
}
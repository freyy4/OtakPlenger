<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccountPerformance extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'account_name',
        'platform',
        'followers',
        'total_views',
        'total_likes',
        'total_contents',
        'engagement_rate',
        'recorded_at',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
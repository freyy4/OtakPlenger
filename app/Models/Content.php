<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    use HasFactory;

    protected $fillable = [
        'is_booster',
        'branch_id',
        'editor_id',
        'title',
        'song_name',
        'tiktok_account',
        'tiktok_link',
        'tiktok_views',
        'tiktok_likes',
        'tiktok_comments',
        'tiktok_shares',
        'status',
        'edited_at',
        'raw_material_received_at',
        'edit_started_at',
        'edit_finished_at',
        'review_uploaded_at',
        'approved_at',
        'scheduled_upload_at',
        'uploaded_at',
        'process_note',
        'notes',
        'is_uploaded',
    ];

    protected $casts = [
        'edit_started_at'    => 'datetime',
        'edit_finished_at'   => 'datetime',
        'review_uploaded_at' => 'datetime',
        'approved_at'        => 'datetime', // <--- Menggunakan approved_at
        'uploaded_at'        => 'datetime',
        'is_uploaded'        => 'boolean',
        'is_booster'        => 'boolean',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function editor()
    {
        return $this->belongsTo(Editor::class);
    }
    
    public function boosters()
    {
        return $this->hasMany(ContentBooster::class, 'content_id');
    }
    
    public function getTotalBoosterCostAttribute()
    {
        return $this->boosters->sum('cost');
    }
    
    public function liveBoosters()
    {
        return $this->hasMany(LiveBooster::class, 'content_id');
    }
}
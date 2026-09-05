<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContentBooster extends Model
{
    use HasFactory;

    protected $table = 'content_boosters';

    protected $fillable = [
        'content_id',
        'type',
        'cost',
    ];

    public function content()
    {
        return $this->belongsTo(Content::class, 'content_id');
    }
}
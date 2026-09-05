<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiveBooster extends Model
{
    use HasFactory;

    protected $table = 'live_boosters';

    protected $fillable = [
        'branch_id',
        'content_id',
        'title',
        'target',
        'duration',
        'cost',
        'live_date',
    ];

    protected $casts = [
        'live_date' => 'datetime',
    ];

    // Relasi opsional ke Cabang
    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    // Relasi opsional ke Konten
    public function content()
    {
        return $this->belongsTo(Content::class, 'content_id');
    }
}
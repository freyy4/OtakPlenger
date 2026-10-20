<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workspace extends Model
{
    protected $guarded = ['id'];

    public function users()
    {
        return $this->belongsToMany(User::class, 'workspace_user')->withPivot('role');
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }
}

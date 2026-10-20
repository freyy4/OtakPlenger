<?php

namespace App\Models;

use App\Services\WorkspaceContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkspaceRecord extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }

    public function scopeVisibleTo($query, User $user)
    {
        $workspace = app(WorkspaceContext::class);
        $query->where($this->qualifyColumn('workspace_id'), $workspace->id());
        if ($workspace->role() !== 'admin') {
            $query->whereIn($this instanceof Branch ? $this->qualifyColumn('id') : 'branch_id', $user->branches()->withTrashed()->where('workspace_id', $workspace->id())->select('branches.id'));
        }

        return $query;
    }
}

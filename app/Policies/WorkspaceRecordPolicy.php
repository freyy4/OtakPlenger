<?php

namespace App\Policies;

use App\Models\Booster;
use App\Models\Branch;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\WorkspaceContext;

class WorkspaceRecordPolicy
{
    public function view(User $user, WorkspaceRecord $record): bool
    {
        return $record->newQuery()->visibleTo($user)->whereKey($record->id)->exists();
    }

    public function create(User $user): bool
    {
        return app(WorkspaceContext::class)->membership() !== null;
    }

    public function update(User $user, WorkspaceRecord $record): bool
    {
        return $this->view($user, $record) && (! (($record instanceof Branch) || ($record instanceof Booster)) || app(WorkspaceContext::class)->role() !== 'staff');
    }

    public function delete(User $user, WorkspaceRecord $record): bool
    {
        return $this->update($user, $record) && app(WorkspaceContext::class)->role() !== 'staff';
    }
}

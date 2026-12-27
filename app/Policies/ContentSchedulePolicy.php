<?php

namespace App\Policies;

use App\Models\ContentSchedule;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\WorkspaceContext;

class ContentSchedulePolicy extends WorkspaceRecordPolicy
{
    public function create(User $user): bool
    {
        return in_array(app(WorkspaceContext::class)->role(), ['admin', 'manager'], true);
    }

    public function update(User $user, WorkspaceRecord $record): bool
    {
        return $record instanceof ContentSchedule
            && $this->view($user, $record)
            && in_array(app(WorkspaceContext::class)->role(), ['admin', 'manager'], true);
    }

    public function delete(User $user, WorkspaceRecord $record): bool
    {
        return $this->update($user, $record);
    }
}

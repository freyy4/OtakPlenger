<?php

namespace App\Policies;

use App\Models\User;
use App\Services\WorkspaceContext;

class ManagedRecordPolicy extends WorkspaceRecordPolicy
{
    public function create(User $user): bool
    {
        return in_array(app(WorkspaceContext::class)->role(), ['admin', 'manager']);
    }
}

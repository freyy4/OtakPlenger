<?php

namespace App\Services;

class WorkspaceContext
{
    public function membership()
    {
        return auth()->user()?->workspaces()->where('workspaces.id', session('workspace_id'))->first();
    }

    public function id(): int
    {
        return (int) ($this->membership()?->id ?? abort(403, 'Pilih workspace yang sah.'));
    }

    public function role(): string
    {
        return $this->membership()?->pivot->role ?? '';
    }
}

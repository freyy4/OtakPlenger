<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;

class RequireWorkspace
{
    public function handle(Request $request, Closure $next)
    {
        if (! app(WorkspaceContext::class)->membership()) {
            $workspace = $request->user()->workspaces()->first();
            if (! $workspace) {
                return redirect()->route('workspace.create');
            }
            session(['workspace_id' => $workspace->id]);
        }

        return $next($request);
    }
}

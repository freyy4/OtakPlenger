<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function create()
    {
        return view('kontenpro.workspace');
    }

    public function store(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:100']);
        $w = DB::transaction(function () use ($r, $data) {
            $w = Workspace::create($data);
            $w->users()->attach($r->user(), ['role' => 'admin']);

            return $w;
        });
        session(['workspace_id' => $w->id]);

        return redirect()->route('dashboard');
    }

    public function switch(Request $r)
    {
        $r->validate(['workspace_id' => 'required|integer']);
        $w = $r->user()->workspaces()->findOrFail($r->workspace_id);
        session(['workspace_id' => $w->id]);

        return redirect()->route('dashboard');
    }

    public function members(WorkspaceContext $ctx)
    {
        abort_unless($ctx->role() === 'admin', 403);

        return view('kontenpro.members', ['workspace' => Workspace::findOrFail($ctx->id()), 'branches' => Branch::where('workspace_id', $ctx->id())->get()]);
    }

    public function saveMember(Request $r, WorkspaceContext $ctx)
    {
        abort_unless($ctx->role() === 'admin', 403);
        $data = $r->validate(['email' => 'required|email|exists:users,email', 'role' => ['required', Rule::in(['admin', 'manager', 'staff'])], 'branches' => 'array', 'branches.*' => ['integer', Rule::exists('branches', 'id')->where('workspace_id', $ctx->id())->whereNull('deleted_at')]]);
        $user = User::where('email', $data['email'])->firstOrFail();
        abort_if($user->id === $r->user()->id, 422, 'Peran sendiri tidak dapat diubah.');
        DB::transaction(function () use ($data, $ctx, $user) {
            Workspace::findOrFail($ctx->id())->users()->syncWithoutDetaching([$user->id => ['role' => $data['role']]]);
            $ids = Branch::withTrashed()->where('workspace_id', $ctx->id())->pluck('id');
            $user->branches()->detach($ids);
            $user->branches()->attach($data['branches'] ?? []);
        });

        return back()->with('success', 'Akses anggota diperbarui.');
    }
}

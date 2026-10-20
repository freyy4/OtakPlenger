<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Post;
use App\Services\CaptionService;
use App\Services\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CaptionController extends Controller
{
    public function index(Request $r)
    {
        return view('kontenpro.caption', ['branches' => Branch::visibleTo($r->user())->get()]);
    }

    private function rules(Request $r): array
    {
        $f = config('kontenpro.modules.posts.fields');

        return ['title' => 'required|string|max:255', 'branch_id' => ['required', Rule::in(Branch::visibleTo($r->user())->pluck('id')->all())], 'platform' => ['required', Rule::in($f['platform']['options'])], 'format' => ['required', Rule::in($f['format']['options'])], 'pillar' => ['required', Rule::in($f['pillar']['options'])], 'tone' => 'required|string|max:100'];
    }

    public function generate(Request $r, CaptionService $service)
    {
        $data = $r->validate($this->rules($r));
        $data['branch'] = Branch::findOrFail($data['branch_id'])->name;
        try {
            return back()->withInput()->with('caption_result', $service->generate($data));
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['ai' => $e->getMessage()]);
        }
    }

    public function draft(Request $r, WorkspaceContext $ctx)
    {
        $data = $r->validate($this->rules($r) + ['caption' => 'required|string|max:20000', 'hook' => 'nullable|string|max:5000', 'cta' => 'nullable|string|max:5000', 'hashtags' => 'nullable|string|max:5000']);
        unset($data['tone']);
        $data['caption'] = implode("\n\n", array_filter([$data['hook'] ?? null, $data['caption'], $data['cta'] ?? null]));
        unset($data['hook'],$data['cta']);
        $post = Post::create($data + ['workspace_id' => $ctx->id(), 'status' => 'draft']);

        return redirect()->route('records.edit', ['posts', $post->id]);
    }
}

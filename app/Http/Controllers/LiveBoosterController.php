<?php
namespace App\Http\Controllers;

use App\Models\LiveBooster;
use App\Models\Branch;
use App\Models\Content;
use Illuminate\Http\Request;

class LiveBoosterController extends Controller
{
    public function index(Request $request)
    {
        $query = LiveBooster::with(['branch', 'content']);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $liveBoosters = $query->latest()->paginate(10)->withQueryString();
        $branches = Branch::all();
        $contents = Content::select('id', 'title')->latest()->get();

        return view('live_boosters.index', compact('liveBoosters', 'branches', 'contents'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:255',
            'branch_id'  => 'nullable|exists:branches,id',
            'content_id' => 'nullable|exists:contents,id', // Sekarang BOLEH KOSONG
            'target'     => 'required|string|max:255',
            'duration'   => 'required|numeric|min:0.1',
            'cost'       => 'required|numeric|min:0',
            'live_date'  => 'nullable|date',
        ]);

        LiveBooster::create($validated);

        return redirect()
            ->route('live-boosters.index')
            ->with('success', 'Sesi Live Booster berhasil ditambahkan!');
    }

    public function update(Request $request, LiveBooster $liveBooster)
    {
        $validated = $request->validate([
            'title'      => 'required|string|max:255',
            'branch_id'  => 'nullable|exists:branches,id',
            'content_id' => 'nullable|exists:contents,id',
            'target'     => 'required|string|max:255',
            'duration'   => 'required|numeric|min:0.1',
            'cost'       => 'required|numeric|min:0',
            'live_date'  => 'nullable|date',
        ]);

        $liveBooster->update($validated);

        return redirect()
            ->route('live-boosters.index')
            ->with('success', 'Sesi Live Booster berhasil diperbarui!');
    }

    public function destroy(LiveBooster $liveBooster)
    {
        $liveBooster->delete();

        return redirect()
            ->back()
            ->with('success', 'Sesi Live Booster berhasil dihapus!');
    }
}
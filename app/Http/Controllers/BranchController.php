<?php
namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    /**
     * Menampilkan daftar semua cabang.
     */
    public function index()
    {
        $branches = Branch::latest()->paginate(10);

        return view('branches.index', compact('branches'));
    }

    /**
     * Menyimpan cabang baru (STORE).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:255',
            'tiktok_username'    => 'nullable|string|max:255',
            'tiktok_profile_url' => 'nullable|url|max:500',
        ]);

        Branch::create($validated);

        return redirect()
            ->back()
            ->with('success', 'Cabang baru berhasil ditambahkan!');
    }

    /**
     * Memperbarui data cabang (UPDATE).
     */
    public function update(Request $request, Branch $branch)
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:255',
            'tiktok_username'    => 'nullable|string|max:255',
            'tiktok_profile_url' => 'nullable|url|max:500',
        ]);

        $branch->update($validated);

        return redirect()
            ->back()
            ->with('success', 'Data cabang berhasil diperbarui!');
    }

    /**
     * Menghapus cabang (DESTROY).
     */
    public function destroy(Branch $branch)
    {
        $branch->delete();

        return redirect()
            ->back()
            ->with('success', 'Cabang berhasil dihapus!');
    }
}
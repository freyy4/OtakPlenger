<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    /**
     * Menampilkan daftar user beserta cabang yang dikelola.
     */
    public function index()
    {
        // Ambil data user beserta relasi cabang (branches) menggunakan eager loading
        $users = User::with('branches')->latest()->paginate(10);
        
        // Ambil semua daftar cabang untuk pilihan di checkbox modal
        $branches = Branch::all();

        return view('users.index', compact('users', 'branches'));
    }

    /**
     * Menyimpan data user baru beserta cabang-cabang yang dipegang.
     */
    public function store(Request $request)
    {
        // Validasi input
        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'     => ['required', 'string', 'min:8'],
            'role'         => ['required', 'string'],
            'branch_ids'   => ['nullable', 'array'],         // Array ID cabang yang dicentang
            'branch_ids.*' => ['exists:branches,id'],      // Memastikan tiap ID cabang ada di tabel branches
        ]);

        // 1. Buat User Baru di Tabel `users`
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
        ]);

        // 2. Simpan Relasi Cabang ke Tabel Pivot `branchess_user`
        if ($request->filled('branch_ids')) {
            $user->branches()->attach($request->branch_ids);
        }

        return redirect()->back()->with('success', 'User baru berhasil ditambahkan!');
    }

    /**
     * Mengubah data user & memperbarui cabang yang dikelola.
     */
    public function update(Request $request, User $user)
    {
        // Validasi input
        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password'     => ['nullable', 'string', 'min:8'],
            'role'         => ['required', 'string'],
            'branch_ids'   => ['nullable', 'array'],
            'branch_ids.*' => ['exists:branches,id'],
        ]);

        $data = [
            'name'  => $request->name,
            'email' => $request->email,
            'role'  => $request->role,
        ];

        // Update password hanya jika diisi
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        // 1. Update data dasar user
        $user->update($data);

        // 2. Sync/Pembaruan cabang yang dipegang di tabel `branchess_user`
        // Method sync() otomatis menghapus centang yang dilepas dan menambah centang yang baru
        $user->branches()->sync($request->input('branch_ids', []));

        return redirect()->back()->with('success', 'Data user berhasil diperbarui!');
    }

    /**
     * Menghapus user.
     */
    public function destroy(User $user)
    {
        // Hapus dulu relasi user di tabel pivot `branchess_user`
        $user->branches()->detach();

        // Hapus data user
        $user->delete();

        return redirect()->back()->with('success', 'User berhasil dihapus!');
    }
}
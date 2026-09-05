<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - ContentHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen">

    <div class="flex flex-col md:flex-row">
        {{-- Sidebar --}}
        @include('partials.sidebar')

        <main class="flex-1 min-w-0 bg-slate-900 p-4 sm:p-6 lg:p-8 min-h-screen">
            @include('partials.navbar')

            <!-- Header -->
            <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 pb-4 border-b border-slate-800">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                        <i data-lucide="users" class="w-6 h-6 text-indigo-500"></i>
                        Kelola User & Akses Cabang
                    </h2>
                    <p class="text-slate-400 text-xs sm:text-sm mt-0.5">Tambah user baru dan atur cabang mana saja yang dikelola.</p>
                </div>

                <button onclick="openAddModal()" class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-medium text-xs sm:text-sm rounded-xl transition shadow-lg shadow-indigo-600/20 active:scale-95">
                    <i data-lucide="user-plus" class="w-4 h-4"></i> Tambah User
                </button>
            </header>

            <!-- Flash Alert -->
            @if(session('success'))
                <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded-xl text-sm flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4"></i> {{ session('success') }}
                    </span>
                    <button onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-emerald-200">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 bg-rose-500/10 border border-rose-500/20 text-rose-400 rounded-xl text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Tabel Data User -->
            <div class="bg-slate-800/50 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-300">
                        <thead class="bg-slate-950/80 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="p-3.5 sm:p-4">Nama User</th>
                                <th class="p-3.5 sm:p-4">Email</th>
                                <th class="p-3.5 sm:p-4">Role</th>
                                <th class="p-3.5 sm:p-4">Cabang yang Dikelola</th>
                                <th class="p-3.5 sm:p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($users as $user)
                                <tr class="hover:bg-slate-800/30 transition">
                                    <!-- Nama User -->
                                    <td class="p-3.5 sm:p-4 font-semibold text-white">
                                        {{ $user->name }}
                                    </td>

                                    <!-- Email -->
                                    <td class="p-3.5 sm:p-4 text-slate-400">
                                        {{ $user->email }}
                                    </td>

                                    <!-- Role -->
                                    <td class="p-3.5 sm:p-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                            @if($user->role === 'admin') bg-purple-500/10 text-purple-400 border border-purple-500/20
                                            @elseif($user->role === 'medsos') bg-amber-500/10 text-amber-400 border border-amber-500/20
                                            @else bg-slate-700/50 text-slate-300 border border-slate-600/30 @endif">
                                            {{ ucfirst($user->role ?? 'Staff') }}
                                        </span>
                                    </td>

                                    <!-- List Cabang yang Dikelola -->
                                    <td class="p-3.5 sm:p-4">
                                        <div class="flex flex-wrap gap-1 max-w-md">
                                            @forelse($user->branches as $branch)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 rounded-md text-[11px] font-medium">
                                                    <i data-lucide="building-2" class="w-3 h-3"></i>
                                                    {{ $branch->name }}
                                                </span>
                                            @empty
                                                <span class="text-slate-500 text-xs italic">- Belum ada cabang -</span>
                                            @endforelse
                                        </div>
                                    </td>

                                    <!-- Aksi -->
                                    <td class="p-3.5 sm:p-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button onclick="openEditModal({{ json_encode($user) }}, {{ json_encode($user->branches->pluck('id')) }})" class="p-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 rounded-lg border border-slate-700 transition" title="Edit User & Cabang">
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </button>

                                            <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus user {{ $user->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 bg-slate-800 hover:bg-rose-500/20 text-rose-400 rounded-lg border border-slate-700 hover:border-rose-500/30 transition" title="Hapus User">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-slate-500">
                                        <i data-lucide="users" class="w-8 h-8 mx-auto mb-2 opacity-30"></i>
                                        <p class="text-xs">Belum ada user yang terdaftar.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            @if($users->hasPages())
                <div class="mt-6">
                    {{ $users->links() }}
                </div>
            @endif

        </main>
    </div>

    <!-- MODAL TAMBAH & EDIT USER -->
    <div id="userModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl">
            
            <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between">
                <h3 id="modalTitle" class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                    <i data-lucide="user-plus" class="w-5 h-5 text-indigo-500"></i>
                    Tambah User Baru
                </h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="userForm" method="POST" action="{{ route('users.store') }}" class="p-4 sm:p-5 space-y-4">
                @csrf
                <input type="hidden" id="methodField" name="_method" value="POST">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Nama Lengkap -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                        <input type="text" id="name" name="name" required placeholder="Contoh: Budi Medsos" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Email <span class="text-rose-500">*</span></label>
                        <input type="email" id="email" name="email" required placeholder="budi@domain.com" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">
                            Password <span id="passwordRequired" class="text-rose-500">*</span>
                        </label>
                        <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-indigo-500">
                    </div>

                    <!-- Role -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Role / Peran <span class="text-rose-500">*</span></label>
                        <select id="role" name="role" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-indigo-500">
                            <option value="medsos">Tim Medsos</option>
                            <option value="host">Host Streamer</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>

                <!-- Multiple Checkbox Pilih Cabang -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-medium text-slate-300">Pilih Cabang yang Dikelola</label>
                        <button type="button" onclick="selectAllBranches(true)" class="text-[11px] text-indigo-400 hover:underline">Pilih Semua</button>
                    </div>
                    
                    <div class="max-h-44 overflow-y-auto bg-slate-950 border border-slate-800 rounded-xl p-3 space-y-2">
                        @forelse($branches as $branch)
                            <label class="flex items-center gap-2.5 text-xs text-slate-300 cursor-pointer hover:text-white select-none">
                                <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}" class="branch-checkbox rounded border-slate-800 bg-slate-900 text-indigo-600 focus:ring-indigo-500 w-4 h-4">
                                <span>{{ $branch->name }}</span>
                            </label>
                        @empty
                            <p class="text-xs text-slate-500 text-center py-2">Belum ada cabang terdaftar.</p>
                        @endforelse
                    </div>
                    <p class="text-[10px] text-slate-500 mt-1">Centang beberapa cabang untuk memberikan akses ke akun ini.</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs sm:text-sm font-medium rounded-xl transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-medium rounded-xl transition shadow-lg shadow-indigo-600/20">
                        Simpan
                    </button>
                </div>
            </form>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });

        const modal = document.getElementById('userModal');
        const form = document.getElementById('userForm');
        const modalTitle = document.getElementById('modalTitle');
        const methodField = document.getElementById('methodField');
        const passwordInput = document.getElementById('password');
        const passwordRequired = document.getElementById('passwordRequired');

        function openAddModal() {
            modalTitle.innerHTML = `<i data-lucide="user-plus" class="w-5 h-5 text-indigo-500"></i> Tambah User Baru`;
            form.action = "{{ route('users.store') }}";
            methodField.value = "POST";
            
            passwordInput.required = true;
            passwordRequired.classList.remove('hidden');

            form.reset();
            // Uncheck semua pilihan cabang
            document.querySelectorAll('.branch-checkbox').forEach(cb => cb.checked = false);

            modal.classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        function openEditModal(user, userBranchIds) {
            modalTitle.innerHTML = `<i data-lucide="edit-3" class="w-5 h-5 text-indigo-400"></i> Edit User & Cabang`;
            form.action = `/users/${user.id}`;
            methodField.value = "PUT";

            document.getElementById('name').value = user.name || '';
            document.getElementById('email').value = user.email || '';
            document.getElementById('role').value = user.role || 'medsos';

            passwordInput.required = false;
            passwordInput.value = '';
            passwordRequired.classList.add('hidden');

            // Centang otomatis cabang yang sudah dipegang user
            document.querySelectorAll('.branch-checkbox').forEach(cb => {
                cb.checked = userBranchIds.includes(parseInt(cb.value));
            });

            modal.classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        function selectAllBranches(status) {
            document.querySelectorAll('.branch-checkbox').forEach(cb => cb.checked = status);
        }

        function closeModal() {
            modal.classList.add('hidden');
        }
    </script>
</body>
</html>
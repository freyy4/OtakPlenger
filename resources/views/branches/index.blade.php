<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Cabang - ContentHub</title>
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

            <!-- Header Page -->
            <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 pb-4 border-b border-slate-800">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                        <i data-lucide="building-2" class="w-6 h-6 text-indigo-500"></i>
                        Kelola Cabang
                    </h2>
                    <p class="text-slate-400 text-xs sm:text-sm mt-0.5">Kelola daftar cabang beserta akun TikTok terkait.</p>
                </div>

                <button onclick="openAddModal()" class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-medium text-xs sm:text-sm rounded-xl transition shadow-lg shadow-indigo-600/20 active:scale-95">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Cabang
                </button>
            </header>

            <!-- Alert Success -->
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

            <!-- Tabel Data Cabang (READ) -->
            <div class="bg-slate-800/50 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-300">
                        <thead class="bg-slate-950/80 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="p-3.5 sm:p-4">Nama Cabang</th>
                                <th class="p-3.5 sm:p-4">Username TikTok</th>
                                <th class="p-3.5 sm:p-4">Link Profil TikTok</th>
                                <th class="p-3.5 sm:p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($branches as $branch)
                                <tr class="hover:bg-slate-800/30 transition">
                                    <!-- Nama Cabang -->
                                    <td class="p-3.5 sm:p-4 font-semibold text-white">
                                        {{ $branch->name }}
                                    </td>

                                    <!-- Username TikTok -->
                                    <td class="p-3.5 sm:p-4 text-slate-300">
                                        @if($branch->tiktok_username)
                                            <span class="inline-flex items-center gap-1 font-mono text-indigo-400">
                                                {{ '@' . ltrim($branch->tiktok_username, '@') }}
                                            </span>
                                        @else
                                            <span class="text-slate-500">-</span>
                                        @endif
                                    </td>

                                    <!-- Link Profil TikTok -->
                                    <td class="p-3.5 sm:p-4">
                                        @if($branch->tiktok_profile_url)
                                            <a href="{{ $branch->tiktok_profile_url }}" target="_blank" class="inline-flex items-center gap-1 text-indigo-400 hover:underline">
                                                <span>Lihat Profil</span>
                                                <i data-lucide="external-link" class="w-3 h-3"></i>
                                            </a>
                                        @else
                                            <span class="text-slate-500">-</span>
                                        @endif
                                    </td>

                                    <!-- Aksi (Edit & Hapus) -->
                                    <td class="p-3.5 sm:p-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Edit Button -->
                                            <button onclick="openEditModal({{ json_encode($branch) }})" class="p-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 rounded-lg border border-slate-700 transition" title="Edit Cabang">
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </button>

                                            <!-- Form Delete -->
                                            <form action="{{ route('branches.destroy', $branch->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus cabang {{ $branch->name }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 bg-slate-800 hover:bg-rose-500/20 text-rose-400 rounded-lg border border-slate-700 hover:border-rose-500/30 transition" title="Hapus Cabang">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-slate-500">
                                        <i data-lucide="building-2" class="w-8 h-8 mx-auto mb-2 opacity-30"></i>
                                        <p class="text-xs">Belum ada data cabang yang ditambahkan.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            @if($branches->hasPages())
                <div class="mt-6">
                    {{ $branches->links() }}
                </div>
            @endif

        </main>
    </div>

    <!-- MODAL CREATE & EDIT -->
    <div id="branchModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-md overflow-hidden shadow-2xl">
            
            <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between">
                <h3 id="modalTitle" class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                    <i data-lucide="building-2" class="w-5 h-5 text-indigo-500"></i>
                    Tambah Cabang
                </h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="branchForm" method="POST" action="{{ route('branches.store') }}" class="p-4 sm:p-5 space-y-4">
                @csrf
                <input type="hidden" id="methodField" name="_method" value="POST">

                <!-- Nama Cabang -->
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nama Cabang <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" required placeholder="Contoh: Cabang Jakarta Selatan" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>

                <!-- Username TikTok -->
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Username TikTok</label>
                    <input type="text" id="tiktok_username" name="tiktok_username" placeholder="Contoh: @cabang_jaksel" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>

                <!-- Link Profil TikTok -->
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Link Profil TikTok</label>
                    <input type="url" id="tiktok_profile_url" name="tiktok_profile_url" placeholder="https://www.tiktok.com/@cabang_jaksel" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-indigo-500">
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

        const modal = document.getElementById('branchModal');
        const form = document.getElementById('branchForm');
        const modalTitle = document.getElementById('modalTitle');
        const methodField = document.getElementById('methodField');

        function openAddModal() {
            modalTitle.innerHTML = `<i data-lucide="building-2" class="w-5 h-5 text-indigo-500"></i> Tambah Cabang`;
            form.action = "{{ route('branches.store') }}";
            methodField.value = "POST";
            
            form.reset();
            modal.classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        function openEditModal(data) {
            modalTitle.innerHTML = `<i data-lucide="edit-3" class="w-5 h-5 text-indigo-400"></i> Edit Cabang`;
            form.action = `/branches/${data.id}`;
            methodField.value = "PUT";

            document.getElementById('name').value = data.name || '';
            document.getElementById('tiktok_username').value = data.tiktok_username || '';
            document.getElementById('tiktok_profile_url').value = data.tiktok_profile_url || '';

            modal.classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        function closeModal() {
            modal.classList.add('hidden');
        }
    </script>
</body>
</html>
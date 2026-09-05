<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Live Booster / Ads - ContentHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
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
                        <i data-lucide="radio" class="w-6 h-6 text-rose-500 animate-pulse"></i>
                        Live Booster & Ads
                    </h2>
                    <p class="text-slate-400 text-xs sm:text-sm mt-0.5">Kelola iklan dan campaign sesi live streaming secara independen.</p>
                </div>

                <button onclick="openAddModal()" class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-rose-600 hover:bg-rose-500 text-white font-medium text-xs sm:text-sm rounded-xl transition shadow-lg shadow-rose-600/20 active:scale-95">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Live Booster
                </button>
            </header>

            <!-- Alert Flash Message -->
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

            <!-- Filter Bar -->
            <div class="p-3.5 sm:p-4 bg-slate-800/40 border border-slate-800 rounded-2xl mb-6">
                <form method="GET" action="{{ route('live-boosters.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <select name="branch_id" onchange="this.form.submit()" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-500">
                            <option value="">Semua Cabang</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <select name="target" onchange="this.form.submit()" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-500">
                            <option value="">Semua Target</option>
                            <option value="VIEWERS" {{ request('target') == 'VIEWERS' ? 'selected' : '' }}>Live Viewers</option>
                            <option value="GMV_SALES" {{ request('target') == 'GMV_SALES' ? 'selected' : '' }}>Penjualan / GMV</option>
                            <option value="TRAFFIC" {{ request('target') == 'TRAFFIC' ? 'selected' : '' }}>Traffic / Penonton</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs sm:text-sm font-medium rounded-xl transition flex items-center justify-center gap-1.5">
                            <i data-lucide="filter" class="w-3.5 h-3.5"></i> Filter
                        </button>
                        @if(request()->hasAny(['branch_id', 'target']))
                            <a href="{{ route('live-boosters.index') }}" class="px-3 py-2 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs sm:text-sm font-medium rounded-xl transition" title="Reset Filter">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Table Data (READ) -->
            <div class="bg-slate-800/50 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-300">
                        <thead class="bg-slate-950/80 text-slate-400 uppercase text-[10px] tracking-wider border-b border-slate-800">
                            <tr>
                                <th class="p-3.5 sm:p-4">Sesi Live</th>
                                <th class="p-3.5 sm:p-4">Cabang</th>
                                <th class="p-3.5 sm:p-4">Target</th>
                                <th class="p-3.5 sm:p-4">Durasi</th>
                                <th class="p-3.5 sm:p-4">Budget</th>
                                <th class="p-3.5 sm:p-4">Konten Terkait</th>
                                <th class="p-3.5 sm:p-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($liveBoosters as $item)
                                <tr class="hover:bg-slate-800/30 transition">
                                    <td class="p-3.5 sm:p-4 font-semibold text-white">
                                        {{ $item->title }}
                                        @if($item->live_date)
                                            <span class="block text-[10px] font-normal text-slate-400 mt-0.5">
                                                {{ \Carbon\Carbon::parse($item->live_date)->format('d M Y, H:i') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="p-3.5 sm:p-4 text-slate-300">
                                        {{ $item->branch->name ?? 'Umum' }}
                                    </td>
                                    <td class="p-3.5 sm:p-4">
                                        <span class="px-2 py-0.5 bg-rose-500/10 text-rose-400 border border-rose-500/20 rounded-md text-[11px] font-medium">
                                            {{ $item->target }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 sm:p-4 text-slate-300 font-mono">
                                        {{ $item->duration }} Jam
                                    </td>
                                    <td class="p-3.5 sm:p-4 font-mono font-bold text-amber-400">
                                        Rp {{ number_format($item->cost, 0, ',', '.') }}
                                    </td>
                                    <td class="p-3.5 sm:p-4 text-slate-400 text-xs">
                                        {{ $item->content->title ?? '-' }}
                                    </td>
                                    <td class="p-3.5 sm:p-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <!-- Edit Button -->
                                            <button onclick="openEditModal({{ json_encode($item) }})" class="p-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 rounded-lg border border-slate-700 transition" title="Edit">
                                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                            </button>

                                            <!-- Form Delete (DELETE) -->
                                            <form action="{{ route('live-boosters.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data sesi live booster ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 bg-slate-800 hover:bg-rose-500/20 text-rose-400 rounded-lg border border-slate-700 hover:border-rose-500/30 transition" title="Hapus">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-slate-500">
                                        <i data-lucide="radio" class="w-8 h-8 mx-auto mb-2 opacity-30"></i>
                                        <p class="text-xs">Belum ada data Live Booster terdaftar.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            @if($liveBoosters->hasPages())
                <div class="mt-6">
                    {{ $liveBoosters->links() }}
                </div>
            @endif

        </main>
    </div>

    <!-- MODAL CREATE & EDIT -->
    <div id="liveBoosterModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl">
            
            <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between">
                <h3 id="modalTitle" class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                    <i data-lucide="radio" class="w-5 h-5 text-rose-500"></i>
                    Tambah Live Booster
                </h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-white transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="liveBoosterForm" method="POST" action="{{ route('live-boosters.store') }}" class="p-4 sm:p-5 space-y-4">
                @csrf
                <input type="hidden" id="methodField" name="_method" value="POST">

                <!-- Nama / Judul Live -->
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Nama Sesi Live <span class="text-rose-500">*</span></label>
                    <input type="text" id="title" name="title" required placeholder="Contoh: Flash Sale Big Ramadan Live" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white placeholder-slate-600 focus:outline-none focus:border-rose-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Cabang (Opsional) -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Cabang</label>
                        <select id="branch_id" name="branch_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-500">
                            <option value="">-- Semua / Umum --</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Target Utama -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Target Campaign <span class="text-rose-500">*</span></label>
                        <select id="target" name="target" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-500">
                            <option value="VIEWERS">Live Viewers</option>
                            <option value="GMV_SALES">Penjualan / GMV</option>
                            <option value="TRAFFIC">Traffic / Penonton</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Durasi Live -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Durasi (Jam) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.1" id="duration" name="duration" required placeholder="1.5" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-500">
                    </div>

                    <!-- Budget / Cost -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Budget (Rp) <span class="text-rose-500">*</span></label>
                        <input type="number" id="cost" name="cost" required placeholder="100000" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-amber-300 focus:outline-none focus:border-rose-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Tanggal Live (Opsional) -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Tanggal Sesi Live</label>
                        <input type="date" id="live_date" name="live_date" value="{{ date('Y-m-d') }}" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-500">
                    </div>

                    <!-- Konten Terkait (Opsional) -->
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Konten Terkait (Opsional)</label>
                        <select id="content_id" name="content_id" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-rose-500">
                            <option value="">-- Standalone (Tanpa Konten) --</option>
                            @foreach($contents as $content)
                                <option value="{{ $content->id }}">{{ $content->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-800">
                    <button type="button" onclick="closeModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs sm:text-sm font-medium rounded-xl transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white text-xs sm:text-sm font-medium rounded-xl transition shadow-lg shadow-rose-600/20">
                        Simpan Data
                    </button>
                </div>
            </form>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });

        const modal = document.getElementById('liveBoosterModal');
        const form = document.getElementById('liveBoosterForm');
        const modalTitle = document.getElementById('modalTitle');
        const methodField = document.getElementById('methodField');

        function openAddModal() {
            modalTitle.innerHTML = `<i data-lucide="radio" class="w-5 h-5 text-rose-500"></i> Tambah Live Booster`;
            form.action = "{{ route('live-boosters.store') }}";
            methodField.value = "POST";
            
            // Reset Form Inputs
            form.reset();
            document.getElementById('branch_id').value = '';
            document.getElementById('content_id').value = '';
            
            modal.classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        function openEditModal(data) {
            modalTitle.innerHTML = `<i data-lucide="edit-3" class="w-5 h-5 text-indigo-400"></i> Edit Live Booster`;
            form.action = `/live-boosters/${data.id}`;
            methodField.value = "PUT";

            // Populate Form Inputs
            document.getElementById('title').value = data.title || '';
            document.getElementById('branch_id').value = data.branch_id || '';
            document.getElementById('target').value = data.target || 'VIEWERS';
            document.getElementById('duration').value = data.duration || '';
            document.getElementById('cost').value = data.cost || '';
            document.getElementById('content_id').value = data.content_id || '';
            
            if (data.live_date) {
                const dateVal = new Date(data.live_date);
                dateVal.setMinutes(dateVal.getMinutes() - dateVal.getTimezoneOffset());
                document.getElementById('live_date').value = dateVal.toISOString().slice(0, 16);
            } else {
                document.getElementById('live_date').value = '';
            }

            modal.classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        function closeModal() {
            modal.classList.add('hidden');
        }
    </script>
</body>
</html>
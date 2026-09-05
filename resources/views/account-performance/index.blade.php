<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performa Akun Cabang</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-950 text-slate-100 font-sans antialiased min-h-screen">

    <div class="space-y-6 p-6 max-w-7xl mx-auto">
        
        <!-- Header Page & Dropdown Filter Cabang -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-xl font-bold text-white flex items-center gap-2">
                    <i data-lucide="bar-chart-3" class="w-6 h-6 text-indigo-400"></i> Performa Akun Cabang
                </h1>
                <p class="text-xs text-slate-400 mt-1">Monitoring statistik akun, grafik akumulasi cabang, dan konten terpopular.</p>
            </div>

            <!-- Filter Cabang (Database dynamic) -->
            <form method="GET" action="{{ route('account-performance.index') }}" class="flex items-center gap-2">
                <label for="branch_id" class="text-xs text-slate-400 font-medium">Cabang:</label>
                <select name="branch_id" id="branch_id" onchange="this.form.submit()" class="bg-slate-900 border border-slate-800 text-xs text-slate-200 rounded-xl px-3 py-2 focus:ring-1 focus:ring-indigo-500 outline-none cursor-pointer">
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- Summary Metrics Cards (From Internal DB) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
                <span class="text-xs font-semibold text-slate-400 block">Total Followers</span>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-xl font-bold text-indigo-400">{{ number_format($totalFollowers ?? 0) }}</span>
                    <i data-lucide="users" class="w-5 h-5 text-indigo-500/50"></i>
                </div>
            </div>

            <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
                <span class="text-xs font-semibold text-slate-400 block">Total Views</span>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-xl font-bold text-sky-400">{{ number_format($totalViews ?? 0) }}</span>
                    <i data-lucide="eye" class="w-5 h-5 text-sky-500/50"></i>
                </div>
            </div>

            <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
                <span class="text-xs font-semibold text-slate-400 block">Total Likes</span>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-xl font-bold text-rose-400">{{ number_format($totalLikes ?? 0) }}</span>
                    <i data-lucide="heart" class="w-5 h-5 text-rose-500/50"></i>
                </div>
            </div>

            <div class="bg-slate-900 p-4 rounded-xl border border-slate-800">
                <span class="text-xs font-semibold text-slate-400 block">Avg. Engagement Rate</span>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-xl font-bold text-emerald-400">{{ number_format($avgEngagement ?? 0, 2) }}%</span>
                    <i data-lucide="trending-up" class="w-5 h-5 text-emerald-500/50"></i>
                </div>
            </div>
        </div>

        <!-- Analytics Section: Grafik Performance & Top Content Leaderboard -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Grafik Tren Performance (8 Cols) -->
            <div class="lg:col-span-8 bg-slate-900 p-4 rounded-xl border border-slate-800 flex flex-col justify-between shadow-xl">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-xs font-bold text-slate-400 flex items-center gap-1.5">
                            <i data-lucide="line-chart" class="w-4 h-4 text-indigo-400"></i> Performance Analytics
                        </h4>
                        <span class="text-[10px] text-slate-500">Database Record</span>
                    </div>

                    <!-- Canvas Graphic Chart -->
                    <div class="relative h-[280px] w-full">
                        <canvas id="performanceChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top Content Leaderboard (4 Cols) -->
            <div class="lg:col-span-4 bg-slate-900 p-4 rounded-xl border border-slate-800 flex flex-col justify-between shadow-xl">
                <div>
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-800/80">
                        <h4 class="text-xs font-bold text-slate-300 flex items-center gap-2">
                            <i data-lucide="trophy" class="w-4 h-4 text-amber-400"></i> Konten Teratas
                        </h4>
                        <span class="text-[10px] text-slate-500 font-medium">Berdasarkan Views</span>
                    </div>

                    <div class="space-y-2 max-h-[300px] overflow-y-auto pr-1">
                        @forelse($topContents as $index => $content)
                            <div class="bg-slate-950/80 p-2.5 rounded-xl border border-slate-800/80 flex items-start justify-between gap-3 hover:border-slate-700 transition">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <span class="shrink-0 w-5 h-5 rounded-full {{ $index == 0 ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : ($index == 1 ? 'bg-slate-400/20 text-slate-200 border border-slate-400/30' : 'bg-slate-800 text-slate-400') }} flex items-center justify-center text-[10px] font-bold mt-0.5">
                                        #{{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <span class="block text-[11px] font-bold text-indigo-300 truncate">
                                            {{ $content->title ?? 'Tanpa Judul' }}
                                        </span>
                                        <p class="text-xs text-slate-400 mt-0.5 leading-snug truncate">
                                            {{ $content->branch?->name ?? 'Cabang -' }} • Editor: {{ $content->editor?->name ?? 'Belum diatur' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="shrink-0 flex items-center gap-1 px-2 py-1 bg-sky-500/10 text-sky-400 border border-sky-500/20 rounded-lg text-[10px] font-bold">
                                    <i data-lucide="eye" class="w-3 h-3 text-sky-400"></i>
                                    <span>{{ number_format($content->tiktok_views ?? $content->views ?? 0) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-6 text-slate-500 text-xs">
                                Belum ada data konten.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>

        <!-- Table Data Performa Akun -->
        <div class="bg-slate-900 rounded-2xl border border-slate-800 overflow-hidden shadow-xl">
            <div class="p-4 border-b border-slate-800 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-200">Riwayat Performa Akun Cabang</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-950 text-slate-400 uppercase tracking-wider text-[10px] border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Akun & Cabang</th>
                            <th class="py-3 px-4">Platform</th>
                            <th class="py-3 px-4 text-right">Followers</th>
                            <th class="py-3 px-4 text-right">Total Views</th>
                            <th class="py-3 px-4 text-right">Total Likes</th>
                            <th class="py-3 px-4 text-right">Total Konten</th>
                            <th class="py-3 px-4 text-center">Engagement Rate</th>
                            <th class="py-3 px-4 text-center">Tanggal Record</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse($performances as $item)
                            <tr class="hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4">
                                    <span class="font-bold text-white block">{{ $item->account_name }}</span>
                                    <span class="text-[10px] text-slate-500">{{ $item->branch?->name ?? 'Cabang Pusat' }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold uppercase bg-slate-800 text-slate-300 border border-slate-700">
                                        {{ $item->platform }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-semibold text-slate-200">{{ number_format($item->followers) }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-sky-400">{{ number_format($item->total_views) }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-rose-400">{{ number_format($item->total_likes) }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-slate-300">{{ number_format($item->total_contents) }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                        {{ number_format($item->engagement_rate, 2) }}%
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center text-slate-400">{{ \Carbon\Carbon::parse($item->recorded_at)->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-8 text-slate-500">
                                    Belum ada data performa akun.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-800">
                {{ $performances->links() }}
            </div>
        </div>

    </div>

    <!-- Script Init Lucide & Chart.js -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            const ctx = document.getElementById('performanceChart').getContext('2d');
            const labels = @json($chartLabels);
            const viewsData = @json($chartViews);
            const likesData = @json($chartLikes);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels.length ? labels : ['No Data'],
                    datasets: [
                        {
                            label: 'Total Views',
                            data: viewsData.length ? viewsData : [0],
                            borderColor: '#38bdf8',
                            backgroundColor: 'rgba(56, 189, 248, 0.1)',
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2
                        },
                        {
                            label: 'Total Likes',
                            data: likesData.length ? likesData : [0],
                            borderColor: '#fb7185',
                            backgroundColor: 'rgba(251, 113, 133, 0.1)',
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { color: '#94a3b8', font: { size: 11 } }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(51, 65, 85, 0.3)' },
                            ticks: { color: '#64748b', font: { size: 10 } }
                        },
                        y: {
                            grid: { color: 'rgba(51, 65, 85, 0.3)' },
                            ticks: { color: '#64748b', font: { size: 10 } }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
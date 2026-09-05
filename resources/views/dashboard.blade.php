<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Overview - ContentHub</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen">

    <!-- Wrapper Flex dibuat responsive (Flex Column di mobile, Flex Row di Desktop) -->
    <div class="flex flex-col md:flex-row min-h-screen">
        
        <!-- Partials Sidebar -->
        @include('partials.sidebar')

        <!-- Main Content Area -->
        <main class="flex-1 min-w-0 bg-slate-900 p-4 sm:p-6 lg:p-8 overflow-y-auto">
            
            <!-- Partials Navbar -->
            @include('partials.navbar')

            <!-- Notification Banner (Alert) -->
            @if(session('success'))
                <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/20 rounded-xl text-emerald-400 text-sm flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            <!-- 3 Main Key Metrics -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 mb-6 sm:mb-8">
                
                <!-- Card 1: Terupload -->
                <div class="p-5 sm:p-6 bg-slate-800/50 border border-slate-700/50 rounded-2xl relative overflow-hidden">
                    <div class="flex items-center justify-between mb-3 sm:mb-4">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-emerald-400 bg-emerald-400/10 px-2.5 py-1 rounded-full border border-emerald-400/20">
                            Selesai & Publish
                        </span>
                        <div class="p-2 sm:p-2.5 bg-emerald-500/10 text-emerald-400 rounded-xl">
                            <i data-lucide="check-circle-2" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-white mb-1">{{ number_format($stats['konten_terupload'] ?? 0) }}</h3>
                    <p class="text-xs sm:text-sm font-medium text-slate-400">Total Konten Terupload</p>
                </div>

                <!-- Card 2: Belum Terupload -->
                <div class="p-5 sm:p-6 bg-slate-800/50 border border-slate-700/50 rounded-2xl relative overflow-hidden">
                    <div class="flex items-center justify-between mb-3 sm:mb-4">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-amber-400 bg-amber-400/10 px-2.5 py-1 rounded-full border border-amber-400/20">
                            Antrean Produksi
                        </span>
                        <div class="p-2 sm:p-2.5 bg-amber-500/10 text-amber-400 rounded-xl">
                            <i data-lucide="clock" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-white mb-1">{{ number_format($stats['konten_belum_terupload'] ?? 0) }}</h3>
                    <p class="text-xs sm:text-sm font-medium text-slate-400">Konten Belum Terupload</p>
                </div>

                <!-- Card 3: Active Booster -->
                <div class="p-5 sm:p-6 bg-slate-800/50 border border-slate-700/50 rounded-2xl relative overflow-hidden sm:col-span-2 lg:col-span-1">
                    <div class="flex items-center justify-between mb-3 sm:mb-4">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-indigo-400 bg-indigo-400/10 px-2.5 py-1 rounded-full border border-indigo-400/20">
                            Konten Booster
                        </span>
                        <div class="p-2 sm:p-2.5 bg-indigo-500/10 text-indigo-400 rounded-xl">
                            <i data-lucide="rocket" class="w-5 h-5 sm:w-6 sm:h-6"></i>
                        </div>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-white mb-1">{{ number_format($stats['total_konten_booster'] ?? 0) }}</h3>
                    <p class="text-xs sm:text-sm font-medium text-slate-400">Total Konten Booster</p>
                </div>

            </div>

            <!-- Breakdown Pipeline & Calendar Widget -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6 sm:mb-8">
                
                <!-- Status Pipeline / Work Progress -->
                <div class="lg:col-span-2 p-5 sm:p-6 bg-slate-800/50 border border-slate-700/50 rounded-2xl flex flex-col justify-between">
                    <div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 sm:gap-0 mb-4">
                            <h3 class="text-sm sm:text-base font-bold text-white flex items-center gap-2">
                                <i data-lucide="layers" class="w-5 h-5 text-indigo-400"></i>
                                Status Pipeline Produksi Konten
                            </h3>
                            <span class="text-xs text-slate-400 font-mono">Total Belum Upload: {{ $stats['konten_belum_terupload'] ?? 0 }}</span>
                        </div>

                        <!-- Progress Bar Visual -->
                        @php
                            $totalPending = max($stats['konten_belum_terupload'] ?? 0, 1);
                            $rawVal = $stats['breakdown']['raw_received'] ?? 0;
                            $procVal = $stats['breakdown']['on_process'] ?? 0;
                            $revVal = $stats['breakdown']['in_review'] ?? 0;
                            $stockVal = $stats['breakdown']['stock'] ?? 0;

                            $pctRaw = round(($rawVal / $totalPending) * 100);
                            $pctProcess = round(($procVal / $totalPending) * 100);
                            $pctReview = round(($revVal / $totalPending) * 100);
                            $pctStock = round(($stockVal / $totalPending) * 100);
                        @endphp

                        <div class="w-full bg-slate-950 h-3 rounded-full overflow-hidden flex mb-6 p-0.5 border border-slate-800">
                            <div style="width: {{ $pctRaw }}%" class="bg-slate-500 h-full rounded-l-full" title="Mentahan: {{ $pctRaw }}%"></div>
                            <div style="width: {{ $pctProcess }}%" class="bg-amber-500 h-full" title="Proses Edit: {{ $pctProcess }}%"></div>
                            <div style="width: {{ $pctReview }}%" class="bg-blue-500 h-full" title="In Review: {{ $pctReview }}%"></div>
                            <div style="width: {{ $pctStock }}%" class="bg-emerald-500 h-full rounded-r-full" title="Stock Siap Upload: {{ $pctStock }}%"></div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                            <div class="p-3 sm:p-3.5 bg-slate-950/60 border border-slate-800/80 rounded-xl">
                                <div class="flex items-center gap-1.5 sm:gap-2 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                    <p class="text-[11px] sm:text-xs text-slate-400 truncate">RAW Received</p>
                                </div>
                                <p class="text-lg sm:text-xl font-bold text-white">{{ $rawVal }}</p>
                            </div>

                            <div class="p-3 sm:p-3.5 bg-slate-950/60 border border-slate-800/80 rounded-xl">
                                <div class="flex items-center gap-1.5 sm:gap-2 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                    <p class="text-[11px] sm:text-xs text-slate-400 truncate">Proses Edit</p>
                                </div>
                                <p class="text-lg sm:text-xl font-bold text-amber-400">{{ $procVal }}</p>
                            </div>

                            <div class="p-3 sm:p-3.5 bg-slate-950/60 border border-slate-800/80 rounded-xl">
                                <div class="flex items-center gap-1.5 sm:gap-2 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-blue-400"></span>
                                    <p class="text-[11px] sm:text-xs text-slate-400 truncate">In Review</p>
                                </div>
                                <p class="text-lg sm:text-xl font-bold text-blue-400">{{ $revVal }}</p>
                            </div>

                            <div class="p-3 sm:p-3.5 bg-slate-950/60 border border-slate-800/80 rounded-xl">
                                <div class="flex items-center gap-1.5 sm:gap-2 mb-1">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                    <p class="text-[11px] sm:text-xs text-slate-400 truncate">Stock Ready</p>
                                </div>
                                <p class="text-lg sm:text-xl font-bold text-emerald-400">{{ $stockVal }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kalender Widget -->
                <div class="p-5 sm:p-6 bg-slate-800/50 border border-slate-700/50 rounded-2xl flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm sm:text-base font-bold text-white flex items-center gap-2">
                                <i data-lucide="calendar" class="w-5 h-5 text-indigo-400"></i>
                                <span id="calendarMonthYear">Agustus 2026</span>
                            </h3>
                            <div class="flex items-center gap-1">
                                <button onclick="prevMonth()" class="p-1 text-slate-400 hover:text-white hover:bg-slate-700/50 rounded-lg transition">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </button>
                                <button onclick="nextMonth()" class="p-1 text-slate-400 hover:text-white hover:bg-slate-700/50 rounded-lg transition">
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Days Header -->
                        <div class="grid grid-cols-7 text-center text-[11px] font-semibold text-slate-400 mb-2">
                            <span class="text-rose-400">Min</span>
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                        </div>

                        <!-- Calendar Grid -->
                        <div id="calendarDays" class="grid grid-cols-7 text-center text-xs gap-y-1">
                            <!-- JS Will Render Days Here -->
                        </div>
                    </div>

                    <!-- Legenda Kalender Upload -->
                    <div class="mt-4 pt-3 border-t border-slate-700/50 flex items-center justify-between text-[11px] text-slate-400">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-indigo-600"></span> Hari Ini
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Upload Konten
                        </span>
                    </div>
                </div>

            </div>
            
            <!-- Section Ringkasan Booster Campaign -->
            <div class="p-5 sm:p-6 bg-slate-800/50 border border-slate-700/50 rounded-2xl mb-6 sm:mb-8">
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 mb-5 border-b border-slate-700/50">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-white flex items-center gap-2">
                            <i data-lucide="rocket" class="w-5 h-5 text-indigo-400"></i>
                            Ringkasan Booster Campaign
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Klik pada kartu cabang untuk melihat detail video & nominal booster.</p>
                    </div>
            
                    <div class="flex items-center gap-4 bg-indigo-500/10 border border-indigo-500/20 px-4 py-2.5 rounded-xl self-start sm:self-auto">
                        <div class="p-2 bg-indigo-500/20 text-indigo-400 rounded-lg">
                            <i data-lucide="zap" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-indigo-300 block">Total Overall</span>
                            <span class="text-sm font-bold text-white leading-tight block">
                                {{ $totalOverallBooster ?? 0 }} Item Booster <span class="text-slate-400 font-normal">|</span> Rp {{ number_format($totalOverallCost ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @forelse($branchesBooster ?? [] as $branch)
                        <div onclick="openBoosterDetailModal({{ json_encode($branch) }})" 
                             class="p-4 bg-slate-900/80 border border-slate-800 rounded-xl flex flex-col justify-between hover:border-indigo-500/50 hover:bg-slate-900 transition cursor-pointer group">
                            <div>
                                <div class="flex items-center justify-between mb-3 gap-2">
                                    <span class="text-xs font-bold text-slate-200 truncate flex items-center gap-1.5 group-hover:text-indigo-400 transition">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                        <span class="truncate">{{ $branch->name }}</span>
                                    </span>
                                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500 group-hover:text-indigo-400 transition"></i>
                                </div>
            
                                <div class="grid grid-cols-2 gap-2 text-xs mb-3">
                                    <div class="p-2.5 bg-slate-950/60 rounded-lg border border-slate-800/80">
                                        <span class="text-[10px] text-slate-400 block mb-0.5">Video Booster</span>
                                        <span class="font-bold text-emerald-400 text-sm">
                                            {{ $branch->booster_konten_count ?? 0 }} Video
                                        </span>
                                    </div>
                                    <div class="p-2.5 bg-slate-950/60 rounded-lg border border-slate-800/80">
                                        <span class="text-[10px] text-slate-400 block mb-0.5">Live Booster</span>
                                        <span class="font-bold text-amber-400 text-sm">
                                            {{ $branch->booster_live_count ?? 0 }} Live
                                        </span>
                                    </div>
                                </div>
            
                                <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-xs">
                                    <span class="text-[11px] text-slate-400">Total Biaya:</span>
                                    <span class="font-bold text-white">Rp {{ number_format($branch->total_cost_branch ?? 0, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-6 text-center text-slate-500 text-xs">
                            Belum ada data booster cabang yang terdaftar.
                        </div>
                    @endforelse
                </div>
            
            </div>
            
            <!-- MODAL DETAIL BOOSTER PER CABANG -->
            <div id="boosterDetailModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
                <div class="bg-slate-900 border border-slate-700/80 rounded-2xl w-full max-w-lg overflow-hidden shadow-2xl flex flex-col max-h-[85vh]">
                    
                    <div class="p-4 sm:p-5 border-b border-slate-800 flex items-center justify-between bg-slate-950/50">
                        <div>
                            <h3 id="modalBranchName" class="text-base font-bold text-white flex items-center gap-2">
                                <i data-lucide="map-pin" class="w-4 h-4 text-indigo-400"></i>
                                Detail Booster Cabang
                            </h3>
                            <p id="modalBranchSub" class="text-xs text-slate-400 mt-0.5">Daftar item konten dan live yang di-booster.</p>
                        </div>
                        <button onclick="closeBoosterDetailModal()" class="p-1.5 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
            
                    <div class="p-4 sm:p-5 overflow-y-auto space-y-4 flex-1">
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-emerald-400 mb-2 flex items-center gap-1.5">
                                <i data-lucide="video" class="w-3.5 h-3.5"></i> Video Konten
                            </h4>
                            <div id="modalContentList" class="space-y-2"></div>
                        </div>
            
                        <hr class="border-slate-800">
            
                        <div>
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-amber-400 mb-2 flex items-center gap-1.5">
                                <i data-lucide="radio" class="w-3.5 h-3.5"></i> Live Streaming
                            </h4>
                            <div id="modalLiveList" class="space-y-2"></div>
                        </div>
                    </div>
            
                    <div class="p-4 border-t border-slate-800 bg-slate-950/50 flex items-center justify-between">
                        <span class="text-xs text-slate-400">Total Pengeluaran:</span>
                        <span id="modalTotalCost" class="text-base font-extrabold text-white">Rp 0</span>
                    </div>
            
                </div>
            </div>

            <!-- Recent Created Contents Section -->
            <div class="p-4 sm:p-6 bg-slate-800/50 border border-slate-700/50 rounded-2xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 mb-6">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-white flex items-center gap-2">
                            <i data-lucide="history" class="w-5 h-5 text-indigo-400"></i>
                            Konten Terakhir Ditambahkan
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">5 antrean video terbaru dalam sistem.</p>
                    </div>

                    <div class="flex items-center">
                        <a href="{{ route('contents.index') }}" class="w-full sm:w-auto px-3.5 py-2 bg-slate-900 hover:bg-slate-950 border border-slate-700/80 text-xs font-medium text-slate-300 rounded-xl transition flex items-center justify-center gap-1.5">
                            Lihat Semua Konten
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>

                <!-- TAMPILAN MOBILE: Card List -->
                <div class="block md:hidden space-y-3">
                    @forelse($recentContents as $content)
                    <div class="p-4 bg-slate-900/80 border border-slate-800 rounded-xl space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-semibold text-white text-sm leading-snug">{{ $content->title }}</h4>
                                @if($content->tiktok_account)
                                    <span class="text-xs font-mono text-indigo-400 block mt-0.5">{{ $content->tiktok_account }}</span>
                                @endif
                            </div>
                            <div>
                                @if($content->status === 'UPLOADED')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">UPLOADED</span>
                                @elseif($content->status === 'ON_PROCESS')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20">ON PROCESS</span>
                                @elseif($content->status === 'IN_REVIEW')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-blue-500/10 text-blue-400 border border-blue-500/20">IN REVIEW</span>
                                @elseif($content->status === 'STOCK')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-purple-500/10 text-purple-400 border border-purple-500/20">STOCK</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-slate-700 text-slate-300">{{ $content->status }}</span>
                                @endif
                            </div>
                        </div>
                
                        <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
                            <div>
                                <span class="text-slate-500">Cabang:</span> {{ $content->branch->name ?? '-' }}
                            </div>
                            <div>
                                <span class="text-slate-500">Editor:</span> {{ $content->editor->name ?? '-' }}
                            </div>
                        </div>
                        
                        <div class="text-[11px] text-slate-500 text-right">
                            Input: {{ $content->created_at ? $content->created_at->format('d M Y') : '-' }}
                        </div>
                    </div>
                    @empty
                    <div class="py-8 text-center text-slate-500 text-xs">
                        Belum ada data konten yang tercatat.
                    </div>
                    @endforelse
                </div>

                <!-- TAMPILAN DESKTOP: Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-700/80 text-slate-400 text-xs font-semibold uppercase bg-slate-950/40">
                                <th class="py-3 px-4 rounded-l-xl">Judul Video</th>
                                <th class="py-3 px-4">Cabang</th>
                                <th class="py-3 px-4">Editor Assigned</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right rounded-r-xl">Tanggal Input</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse($recentContents as $content)
                            <tr class="hover:bg-slate-800/40 transition">
                                <td class="py-3.5 px-4 font-medium text-white">
                                    {{ $content->title }}
                                    @if($content->tiktok_account)
                                        <span class="block text-xs font-mono text-indigo-400 mt-0.5">{{ $content->tiktok_account }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-300">{{ $content->branch->name ?? '-' }}</td>
                                <td class="py-3.5 px-4 text-slate-300">
                                    @if($content->editor)
                                        <span class="inline-flex items-center gap-1.5 text-slate-200">
                                            <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                                            {{ $content->editor->name }}
                                        </span>
                                    @else
                                        <span class="text-slate-500 italic">Belum diset</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($content->status === 'UPLOADED')
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">UPLOADED</span>
                                    @elseif($content->status === 'ON_PROCESS')
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20">ON PROCESS</span>
                                    @elseif($content->status === 'IN_REVIEW')
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-500/10 text-blue-400 border border-blue-500/20">IN REVIEW</span>
                                    @elseif($content->status === 'STOCK')
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-purple-500/10 text-purple-400 border border-purple-500/20">STOCK</span>
                                    @else
                                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-slate-700 text-slate-300">{{ $content->status }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right text-slate-400 text-xs">{{ $content->created_at ? $content->created_at->format('d M Y') : '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-500">
                                    Belum ada data konten yang tercatat.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal Component -->
    @include('components.modal-add-content')

<script>
    lucide.createIcons();

    function numberFormat(number) {
        return new Intl.NumberFormat('id-ID').format(number || 0);
    }

    function openModal() {
        document.getElementById('contentModal')?.classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('contentModal')?.classList.add('hidden');
    }

    function openBoosterDetailModal(branch) {
        const modal = document.getElementById('boosterDetailModal');
        if (!modal) return;
    
        document.getElementById('modalBranchName').innerHTML = `<i data-lucide="map-pin" class="w-4 h-4 text-indigo-400"></i> Detail Booster: ${branch.name}`;
        document.getElementById('modalTotalCost').innerText = `Rp ${numberFormat(branch.total_cost_branch)}`;
    
        const contentContainer = document.getElementById('modalContentList');
        if (branch.contents && branch.contents.length > 0) {
            contentContainer.innerHTML = branch.contents.map(item => {
                const itemTotalCost = item.boosters ? item.boosters.reduce((acc, b) => acc + (parseFloat(b.cost) || 0), 0) : 0;
                const boosterItemsHtml = (item.boosters && item.boosters.length > 0)
                    ? item.boosters.map(b => `
                        <div class="flex items-center justify-between text-[11px] text-slate-400 py-0.5">
                            <span>${b.type || b.name || 'Booster'}</span>
                            <span class="font-medium text-slate-300">Rp ${numberFormat(b.cost)}</span>
                        </div>
                    `).join('')
                    : `<div class="text-[11px] text-slate-500 italic">Tidak ada item booster</div>`;
    
                return `
                    <div class="p-3 bg-slate-950/60 border border-slate-800 rounded-xl space-y-2">
                        <div class="border-b border-slate-800/80 pb-2">
                            <p class="font-semibold text-slate-200 text-xs truncate">${item.title}</p>
                            <span class="text-[10px] text-slate-500 block">${item.tiktok_account || 'Tanpa Akun'}</span>
                        </div>
                        <div class="space-y-0.5 px-1">${boosterItemsHtml}</div>
                        <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between text-xs font-bold">
                            <span class="text-slate-400">Total</span>
                            <span class="text-emerald-400">Rp ${numberFormat(itemTotalCost)}</span>
                        </div>
                    </div>
                `;
            }).join('');
        } else {
            contentContainer.innerHTML = `<p class="text-xs text-slate-500 italic py-1">Tidak ada video konten yang di-booster.</p>`;
        }
    
        const liveContainer = document.getElementById('modalLiveList');
        if (branch.live_boosters && branch.live_boosters.length > 0) {
            liveContainer.innerHTML = branch.live_boosters.map(item => `
                <div class="p-3 bg-slate-950/60 border border-slate-800 rounded-xl flex items-center justify-between text-xs gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-slate-200 truncate">${item.title || 'Live Streaming'}</p>
                        <span class="text-[10px] text-slate-500 block">${item.created_at ? new Date(item.created_at).toLocaleDateString('id-ID') : '-'}</span>
                    </div>
                    <span class="font-bold text-amber-400 shrink-0">
                        Rp ${numberFormat(item.cost)}
                    </span>
                </div>
            `).join('');
        } else {
            liveContainer.innerHTML = `<p class="text-xs text-slate-500 italic py-1">Tidak ada session live streaming yang di-booster.</p>`;
        }
    
        lucide.createIcons();
        modal.classList.remove('hidden');
    }

    function closeBoosterDetailModal() {
        const modal = document.getElementById('boosterDetailModal');
        if (modal) modal.classList.add('hidden');
    }

    // Logic Widget Kalender (Perbaikan pengolahan tanggal Eloquent)
    let currentDate = new Date();
    const monthNames = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

    // Mapping tanggal ke format Y-m-d secara aman
    const contentDates = @json(
        $recentContents->map(function($c) {
            return $c->created_at ? $c->created_at->format('Y-m-d') : null;
        })->filter()->values()
    );

    function renderCalendar() {
        const monthYearLabel = document.getElementById('calendarMonthYear');
        const calendarDays = document.getElementById('calendarDays');
        if (!calendarDays || !monthYearLabel) return;

        const year = currentDate.getFullYear();
        const month = currentDate.getMonth();

        monthYearLabel.innerText = `${monthNames[month]} ${year}`;
        calendarDays.innerHTML = "";

        const firstDayIndex = new Date(year, month, 1).getDay();
        const lastDate = new Date(year, month + 1, 0).getDate();
        const prevLastDate = new Date(year, month, 0).getDate();
        const today = new Date();

        for (let x = firstDayIndex; x > 0; x--) {
            const dayDiv = document.createElement('div');
            dayDiv.className = "py-1 text-slate-600 text-[11px]";
            dayDiv.innerText = prevLastDate - x + 1;
            calendarDays.appendChild(dayDiv);
        }

        for (let i = 1; i <= lastDate; i++) {
            const dayDiv = document.createElement('div');
            const dateObj = new Date(year, month, i);
            const isToday = dateObj.toDateString() === today.toDateString();
            const isSunday = dateObj.getDay() === 0;

            const formattedMonth = String(month + 1).padStart(2, '0');
            const formattedDay = String(i).padStart(2, '0');
            const dateString = `${year}-${formattedMonth}-${formattedDay}`;

            const hasContent = contentDates.includes(dateString);

            let baseClasses = "py-1 rounded-md font-medium transition cursor-pointer flex flex-col items-center justify-center relative hover:bg-slate-700/50 ";
            
            if (isToday) {
                baseClasses += "bg-indigo-600 text-white font-bold ";
            } else if (isSunday) {
                baseClasses += "text-rose-400 ";
            } else {
                baseClasses += "text-slate-300 ";
            }

            dayDiv.className = baseClasses;
            dayDiv.innerText = i;

            if (hasContent) {
                const dot = document.createElement('span');
                dot.className = `w-1.5 h-1.5 rounded-full ${isToday ? 'bg-white' : 'bg-emerald-400'} mt-0.5`;
                dot.title = "Ada konten dibuat pada tanggal ini";
                dayDiv.appendChild(dot);
            }

            calendarDays.appendChild(dayDiv);
        }
    }

    function prevMonth() {
        currentDate.setMonth(currentDate.getMonth() - 1);
        renderCalendar();
    }

    function nextMonth() {
        currentDate.setMonth(currentDate.getMonth() + 1);
        renderCalendar();
    }

    document.addEventListener("DOMContentLoaded", () => {
        renderCalendar();
    });
</script>
</body>
</html>
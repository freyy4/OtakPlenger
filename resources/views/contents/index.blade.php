<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Konten - ContentHub Mobile & Desktop</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            -webkit-tap-highlight-color: transparent;
        }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen pb-12">

    <div class="flex flex-col md:flex-row">
        {{-- Sidebar --}}
        @include('partials.sidebar')

        <main class="flex-1 min-w-0 bg-slate-900 p-4 sm:p-6 lg:p-8 min-h-screen">
            @include('partials.navbar')

            <!-- Header Mobile Optimised -->
            <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 pb-4 border-b border-slate-800">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight flex items-center gap-2">
                        Daftar Konten Video
                        <span class="px-2 py-0.5 text-[10px] sm:text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20 rounded-full flex items-center gap-1">
                            <i data-lucide="zap" class="w-3 h-3"></i> Booster
                        </span>
                        <!-- Indikator Auto Polling Live -->
                        <span class="px-2 py-0.5 text-[10px] sm:text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-full flex items-center gap-1.5 animate-pulse">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Live Sync
                        </span>
                    </h2>
                    <p class="text-slate-400 text-xs sm:text-sm mt-0.5">Kelola timeline, TikTok embed, dan statistik iklan booster.</p>
                </div>
                
                <div class="flex items-center gap-2">
                    <button onclick="refreshAllStatsAJAX()" id="btn-refresh-all" class="flex-1 sm:flex-none justify-center flex items-center gap-1.5 px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-medium text-xs sm:text-sm rounded-xl transition active:scale-95">
                        <i data-lucide="refresh-cw" id="icon-refresh-all" class="w-3.5 h-3.5"></i> Sync
                    </button>

                    <button onclick="openModal()" class="flex-1 sm:flex-none justify-center flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-medium text-xs sm:text-sm rounded-xl transition shadow-lg shadow-indigo-600/20 active:scale-95">
                        <i data-lucide="plus" class="w-4 h-4"></i> Tambah
                    </button>
                </div>
            </header>

            <!-- Filter Mobile Bar (Termasuk Filter Per Page, Bulan, & Booster) -->
            <div class="p-3.5 sm:p-4 bg-slate-800/40 border border-slate-800 rounded-2xl mb-6">
                <form method="GET" action="{{ route('contents.index') }}" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-2.5 sm:gap-3">
                        
                        <!-- Search Title -->
                        <div class="lg:col-span-2">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul..." class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
                        </div>

                        <!-- Filter Per Page (10 - 1000 Data) -->
                        <div>
                            <select name="per_page" onchange="this.form.submit()" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-2.5 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                                <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10 Data / Hal</option>
                                <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25 Data / Hal</option>
                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 Data / Hal</option>
                                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 Data / Hal</option>
                                <option value="250" {{ request('per_page') == 250 ? 'selected' : '' }}>250 Data / Hal</option>
                                <option value="500" {{ request('per_page') == 500 ? 'selected' : '' }}>500 Data / Hal</option>
                                <option value="1000" {{ request('per_page') == 1000 ? 'selected' : '' }}>1000 Data / Hal</option>
                            </select>
                        </div>

                        <!-- Filter Bulan -->
                        <div>
                            <input type="month" name="month" value="{{ request('month') }}" onchange="this.form.submit()" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-2.5 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                        </div>

                        <!-- Filter Booster -->
                        <div>
                            <select name="is_booster" onchange="this.form.submit()" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-2.5 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                                <option value="">Semua Booster</option>
                                <option value="1" {{ request('is_booster') === '1' ? 'selected' : '' }}>Aktif Booster</option>
                                <option value="0" {{ request('is_booster') === '0' ? 'selected' : '' }}>Non-Booster</option>
                            </select>
                        </div>

                        <!-- Filter Cabang -->
                        <div>
                            <select name="branch_id" onchange="this.form.submit()" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-2.5 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                                <option value="">Semua Cabang</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Filter Editor -->
                        <div>
                            <select name="editor_id" onchange="this.form.submit()" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-2.5 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                                <option value="">Semua Editor</option>
                                @foreach($editors as $editor)
                                    <option value="{{ $editor->id }}" {{ request('editor_id') == $editor->id ? 'selected' : '' }}>{{ $editor->name }}</option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800/80">
                        <!-- Tampilan Statistik Jumlah Data yang Ditampilkan -->
                        <div class="text-xs text-slate-400">
                            @if($contents->total() > 0)
                                Menampilkan <span class="font-bold text-white">{{ $contents->firstItem() }}</span> - <span class="font-bold text-white">{{ $contents->lastItem() }}</span> dari <span class="font-bold text-indigo-400">{{ $contents->total() }}</span> total konten
                            @else
                                Menampilkan <span class="font-bold text-white">0</span> data
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-medium rounded-xl transition flex items-center justify-center gap-1.5">
                                <i data-lucide="filter" class="w-3.5 h-3.5"></i> Terapkan Filter
                            </button>
                            @if(request()->hasAny(['search', 'branch_id', 'editor_id', 'status', 'month', 'is_booster', 'per_page']))
                                <a href="{{ route('contents.index') }}" class="px-3 py-1.5 bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-medium rounded-xl transition flex items-center gap-1">
                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Reset
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

            <!-- Content Card Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                @forelse($contents as $content)
                <div id="content-card-{{ $content->id }}" class="bg-slate-800/50 border border-slate-700/60 rounded-2xl p-4 sm:p-5 shadow-lg flex flex-col justify-between transition-all duration-200 relative overflow-hidden">
                    
                    <!-- Tag Booster Active & Tombol Hapus -->
                    <div class="absolute top-2 right-2 flex items-center gap-1.5 z-10">
                        <div id="booster-badge-{{ $content->id }}" class="{{ $content->is_booster ? '' : 'hidden' }} bg-gradient-to-l from-amber-500 to-orange-500 text-slate-950 font-extrabold text-[9px] px-2 py-0.5 rounded-md uppercase tracking-wider flex items-center gap-1 shadow-md">
                            <i data-lucide="zap" class="w-2.5 h-2.5 fill-slate-950"></i> Booster
                        </div>

                        <!-- Tombol Hapus Konten -->
                        <button onclick="deleteContent({{ $content->id }})" title="Hapus Konten" class="p-1 bg-slate-900/80 hover:bg-rose-500/20 text-slate-400 hover:text-rose-400 rounded-lg border border-slate-800 hover:border-rose-500/30 transition">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>

                    <div class="mt-2">
                        <!-- Title & Upload Checkbox -->
                        <div class="flex items-start justify-between gap-2.5 mb-3">
                            <div class="flex items-start gap-2 flex-1 min-w-0 pr-12">
                                <label class="relative flex items-center cursor-pointer mt-1 shrink-0">
                                    <input type="checkbox" 
                                           onchange="toggleUploaded({{ $content->id }}, this.checked)"
                                           {{ $content->is_uploaded ? 'checked' : '' }}
                                           class="w-4 h-4 sm:w-5 sm:h-5 accent-indigo-600 bg-slate-950 border-slate-700 rounded transition cursor-pointer">
                                </label>
                                <textarea oninput="this.style.height = ''; this.style.height = this.scrollHeight + 'px'"
                                          onchange="updateField({{ $content->id }}, 'title', this.value)"
                                          rows="1"
                                          class="bg-transparent border-b border-transparent hover:border-slate-600 focus:border-indigo-500 focus:bg-slate-950/60 px-1 py-0.5 rounded text-xs sm:text-sm font-semibold text-white w-full focus:outline-none transition resize-none overflow-hidden leading-snug"
                                          placeholder="Judul Konten...">{{ $content->title }}</textarea>
                            </div>
                        </div>

                        <!-- Status, Cabang & Editor Dropdown Grid -->
                        <div class="grid grid-cols-3 gap-2 mb-3 bg-slate-950/40 p-2 rounded-xl border border-slate-800/80">
                            <div>
                                <label class="block text-[9px] uppercase font-bold text-slate-500 mb-0.5">Status</label>
                                <select id="status-{{ $content->id }}" onchange="updateField({{ $content->id }}, 'status', this.value)"
                                        class="bg-transparent border-none text-slate-300 text-xs w-full p-0 focus:ring-0 cursor-pointer font-semibold">
                                    <option value="RAW_RECEIVED" {{ $content->status == 'RAW_RECEIVED' ? 'selected' : '' }} class="bg-slate-900 text-white">RAW RECEIVED</option>
                                    <option value="ON_PROCESS" {{ $content->status == 'ON_PROCESS' ? 'selected' : '' }} class="bg-slate-900 text-white">ON PROCESS</option>
                                    <option value="IN_REVIEW" {{ $content->status == 'IN_REVIEW' ? 'selected' : '' }} class="bg-slate-900 text-white">IN REVIEW</option>
                                    <option value="STOCK" {{ $content->status == 'STOCK' ? 'selected' : '' }} class="bg-slate-900 text-white">STOCK</option>
                                    <option value="UPLOADED" {{ $content->status == 'UPLOADED' ? 'selected' : '' }} class="bg-slate-900 text-white">UPLOADED</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[9px] uppercase font-bold text-slate-500 mb-0.5">Cabang</label>
                                <select onchange="updateField({{ $content->id }}, 'branch_id', this.value)" class="bg-transparent border-none text-slate-300 text-xs w-full p-0 focus:ring-0 cursor-pointer">
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}" {{ $content->branch_id == $branch->id ? 'selected' : '' }} class="bg-slate-900 text-white">
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[9px] uppercase font-bold text-slate-500 mb-0.5">Editor</label>
                                <select onchange="updateField({{ $content->id }}, 'editor_id', this.value)" class="bg-transparent border-none text-slate-300 text-xs w-full p-0 focus:ring-0 cursor-pointer">
                                    <option value="" class="bg-slate-900 text-slate-500">-- Tanpa Editor --</option>
                                    @foreach($editors as $editor)
                                        <option value="{{ $editor->id }}" {{ $content->editor_id == $editor->id ? 'selected' : '' }} class="bg-slate-900 text-white">
                                            {{ $editor->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Accordion Timeline Tanggal Mobile -->
                        <div class="mb-3">
                            <button onclick="toggleCollapse('timeline-{{ $content->id }}', 'icon-timeline-{{ $content->id }}')" 
                                    type="button" 
                                    class="w-full flex items-center justify-between text-xs text-slate-400 bg-slate-900/40 hover:bg-slate-900 px-3 py-2 rounded-xl border border-slate-800 transition">
                                <span class="flex items-center gap-1.5 font-medium">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-indigo-400"></i> Timeline Produksi
                                </span>
                                <i data-lucide="chevron-down" id="icon-timeline-{{ $content->id }}" class="w-3.5 h-3.5 transition-transform duration-200"></i>
                            </button>

                            <div id="timeline-{{ $content->id }}" class="hidden space-y-1.5 mt-2 pt-1">
                                <!-- Mulai Edit -->
                                <div class="flex items-center justify-between text-xs bg-slate-900/80 p-1.5 px-2 rounded-lg border border-slate-800">
                                    <span class="text-slate-400 text-[11px]">Mulai Edit</span>
                                    <div class="flex items-center gap-1">
                                        <input type="datetime-local" 
                                               id="edit_started_at-{{ $content->id }}"
                                               value="{{ $content->edit_started_at ? $content->edit_started_at->format('Y-m-d\TH:i') : '' }}"
                                               onchange="updateField({{ $content->id }}, 'edit_started_at', this.value)"
                                               class="bg-slate-950 text-slate-300 border border-slate-800 rounded px-1 py-0.5 focus:outline-none text-[10px]">
                                        <button onclick="setNow({{ $content->id }}, 'edit_started_at')" class="p-1 bg-slate-800 rounded text-slate-400 hover:text-white">
                                            <i data-lucide="clock" class="w-3 h-3"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Selesai Edit -->
                                <div class="flex items-center justify-between text-xs bg-slate-900/80 p-1.5 px-2 rounded-lg border border-slate-800">
                                    <span class="text-slate-400 text-[11px]">Selesai Edit</span>
                                    <div class="flex items-center gap-1">
                                        <input type="datetime-local" 
                                               id="edit_finished_at-{{ $content->id }}"
                                               value="{{ $content->edit_finished_at ? $content->edit_finished_at->format('Y-m-d\TH:i') : '' }}"
                                               onchange="updateField({{ $content->id }}, 'edit_finished_at', this.value)"
                                               class="bg-slate-950 text-slate-300 border border-slate-800 rounded px-1 py-0.5 focus:outline-none text-[10px]">
                                        <button onclick="setNow({{ $content->id }}, 'edit_finished_at')" class="p-1 bg-slate-800 rounded text-slate-400 hover:text-white">
                                            <i data-lucide="clock" class="w-3 h-3"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Upload Review -->
                                <div class="flex items-center justify-between text-xs bg-slate-900/80 p-1.5 px-2 rounded-lg border border-slate-800">
                                    <span class="text-slate-400 text-[11px]">Upload Review</span>
                                    <div class="flex items-center gap-1">
                                        <input type="datetime-local" 
                                               id="review_uploaded_at-{{ $content->id }}"
                                               value="{{ $content->review_uploaded_at ? $content->review_uploaded_at->format('Y-m-d\TH:i') : '' }}"
                                               onchange="updateField({{ $content->id }}, 'review_uploaded_at', this.value)"
                                               class="bg-slate-950 text-slate-300 border border-slate-800 rounded px-1 py-0.5 focus:outline-none text-[10px]">
                                        <button onclick="setNow({{ $content->id }}, 'review_uploaded_at')" class="p-1 bg-slate-800 rounded text-slate-400 hover:text-white">
                                            <i data-lucide="clock" class="w-3 h-3"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Tanggal ACC -->
                                <div class="flex items-center justify-between text-xs bg-slate-900/80 p-1.5 px-2 rounded-lg border border-slate-800">
                                    <span class="text-slate-400 text-[11px]">Tanggal ACC</span>
                                    <div class="flex items-center gap-1">
                                        <input type="datetime-local" 
                                               id="approved_at-{{ $content->id }}"
                                               value="{{ $content->approved_at ? $content->approved_at->format('Y-m-d\TH:i') : '' }}"
                                               onchange="updateField({{ $content->id }}, 'approved_at', this.value)"
                                               class="bg-slate-950 text-slate-300 border border-slate-800 rounded px-1 py-0.5 focus:outline-none text-[10px]">
                                        <button onclick="setNow({{ $content->id }}, 'approved_at')" class="p-1 bg-slate-800 rounded text-slate-400 hover:text-white">
                                            <i data-lucide="clock" class="w-3 h-3"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Input TikTok & Embed Player -->
                        <div id="tiktok-container-{{ $content->id }}" class="mt-3 pt-3 border-t border-slate-800/80 {{ $content->is_uploaded ? '' : 'hidden' }}">
                            <label class="block text-[11px] font-semibold text-slate-400 mb-1 flex items-center justify-between">
                                <span class="flex items-center gap-1">
                                    <i data-lucide="link" class="w-3 h-3 text-indigo-400"></i> Link TikTok
                                </span>
                                <div class="flex items-center gap-2">
                                    <button onclick="refreshSingleStatsAJAX({{ $content->id }})" title="Refresh Statistik" class="text-slate-400 hover:text-indigo-400 transition">
                                        <i data-lucide="refresh-cw" id="icon-refresh-{{ $content->id }}" class="w-3 h-3"></i>
                                    </button>
                                    @if($content->tiktok_link)
                                        <a href="{{ $content->tiktok_link }}" target="_blank" class="text-[10px] text-indigo-400 hover:underline flex items-center gap-0.5">
                                            Buka <i data-lucide="external-link" class="w-2.5 h-2.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </label>

                            <input type="url" 
                                   id="tiktok-input-{{ $content->id }}"
                                   value="{{ $content->tiktok_link }}" 
                                   onchange="fetchTikTokStats({{ $content->id }}, this.value)"
                                   placeholder="https://www.tiktok.com/@user/video/..." 
                                   class="w-full bg-slate-950 border border-slate-800 focus:border-indigo-500 rounded-xl px-3 py-1.5 text-xs text-indigo-300 placeholder-slate-600 focus:outline-none transition mb-2">

                            <div id="tiktok-embed-wrapper-{{ $content->id }}" class="mb-3 overflow-hidden rounded-xl border border-slate-800 bg-slate-950/80 flex justify-center items-center min-h-[160px] p-2 relative">
                                @if($content->tiktok_link)
                                    @php
                                        preg_match('/(\d{15,20})/', $content->tiktok_link, $matches);
                                        $videoId = $matches[1] ?? null;
                                    @endphp
                            
                                    @if($videoId)
                                        <div id="tiktok-placeholder-{{ $content->id }}" class="w-full h-[400px] bg-slate-900 rounded-xl flex flex-col items-center justify-center p-4 text-center border border-slate-800">
                                            <div class="w-12 h-12 bg-indigo-600/20 text-indigo-400 rounded-full flex items-center justify-center mb-3 border border-indigo-500/30">
                                                <i data-lucide="play" class="w-6 h-6 fill-indigo-400"></i>
                                            </div>
                                            <p class="text-xs font-semibold text-slate-300 mb-1">Preview Video TikTok</p>
                                            <p class="text-[10px] text-slate-500 mb-3">Klik tombol untuk memuat player</p>
                                            <button type="button" onclick="loadTikTokIframe({{ $content->id }}, '{{ $videoId }}')" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-medium rounded-lg transition active:scale-95 shadow-md shadow-indigo-600/20">
                                                Muat Player
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-500 p-2 text-center">Format URL TikTok tidak valid</span>
                                    @endif
                                @else
                                    <span class="text-[11px] text-slate-600 p-2 text-center">Paste link video di atas untuk melihat preview</span>
                                @endif
                            </div>

                            <!-- Grid Metrik Organik TikTok -->
                            <div id="tiktok-stats-{{ $content->id }}" class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-center bg-slate-950/70 p-1.5 rounded-xl border border-slate-800 mb-3">
                                <div class="bg-slate-900/80 p-1.5 rounded-lg">
                                    <span class="block text-[8px] uppercase font-bold text-slate-500 flex items-center justify-center gap-0.5 mb-0.5">
                                        <i data-lucide="eye" class="w-2.5 h-2.5 text-sky-400"></i> Views
                                    </span>
                                    <span id="stat-views-{{ $content->id }}" class="text-xs font-bold text-slate-200">
                                        {{ number_format($content->tiktok_views ?? 0) }}
                                    </span>
                                </div>
                                <div class="bg-slate-900/80 p-1.5 rounded-lg">
                                    <span class="block text-[8px] uppercase font-bold text-slate-500 flex items-center justify-center gap-0.5 mb-0.5">
                                        <i data-lucide="heart" class="w-2.5 h-2.5 text-rose-400"></i> Likes
                                    </span>
                                    <span id="stat-likes-{{ $content->id }}" class="text-xs font-bold text-slate-200">
                                        {{ number_format($content->tiktok_likes ?? 0) }}
                                    </span>
                                </div>
                                <div class="bg-slate-900/80 p-1.5 rounded-lg">
                                    <span class="block text-[8px] uppercase font-bold text-slate-500 flex items-center justify-center gap-0.5 mb-0.5">
                                        <i data-lucide="message-square" class="w-2.5 h-2.5 text-emerald-400"></i> Komen
                                    </span>
                                    <span id="stat-comments-{{ $content->id }}" class="text-xs font-bold text-slate-200">
                                        {{ number_format($content->tiktok_comments ?? 0) }}
                                    </span>
                                </div>
                                <div class="bg-slate-900/80 p-1.5 rounded-lg">
                                    <span class="block text-[8px] uppercase font-bold text-slate-500 flex items-center justify-center gap-0.5 mb-0.5">
                                        <i data-lucide="share-2" class="w-2.5 h-2.5 text-amber-400"></i> Share
                                    </span>
                                    <span id="stat-shares-{{ $content->id }}" class="text-xs font-bold text-slate-200">
                                        {{ number_format($content->tiktok_shares ?? 0) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Integrated Booster Campaign -->
                            <div class="bg-gradient-to-b from-amber-500/10 to-slate-950/80 border border-amber-500/20 rounded-xl p-2.5">
                                
                                <!-- Header Section Booster + Toggle Switch -->
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-amber-400 flex items-center gap-1">
                                        <i data-lucide="zap" class="w-3.5 h-3.5"></i> Mode Booster / Ads
                                    </span>
                                    
                                    <div class="flex items-center gap-2">
                                        <!-- Tombol Tambah Baris Booster (+) -->
                                        <button type="button" 
                                                id="btn-add-booster-{{ $content->id }}"
                                                onclick="addBoosterItem({{ $content->id }})" 
                                                class="{{ ($content->is_booster ?? false) ? '' : 'hidden' }} px-2 py-0.5 bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/30 rounded text-[10px] font-bold flex items-center gap-1 transition">
                                            <i data-lucide="plus" class="w-3 h-3"></i>
                                            <span>Tambah</span>
                                        </button>
                            
                                        <!-- Toggle Switch Aktif/Nonaktif -->
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" 
                                                   id="is-booster-toggle-{{ $content->id }}"
                                                   onchange="toggleBoosterFields({{ $content->id }}, this.checked)"
                                                   {{ ($content->is_booster ?? false) ? 'checked' : '' }} 
                                                   class="sr-only peer">
                                            <div class="w-7 h-4 bg-slate-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-amber-500"></div>
                                        </label>
                                    </div>
                                </div>
                            
                                <!-- Container Fields Booster -->
                                <div id="booster-fields-{{ $content->id }}" class="{{ ($content->is_booster ?? false) ? '' : 'hidden' }} space-y-2 mt-2 pt-2 border-t border-amber-500/10">
                                    
                                    <div class="flex items-center justify-between px-0.5">
                                        <span class="text-[9px] font-bold text-amber-500 uppercase tracking-wider">Rincian Booster</span>
                                    </div>
                                
                                    <!-- Container List Baris Booster -->
                                    <div id="booster-list-{{ $content->id }}" class="space-y-2">
                                        @forelse($content->boosters ?? [] as $index => $booster)
                                            <div class="booster-item flex items-center gap-1.5 p-1.5 bg-slate-900/90 rounded-lg border border-slate-800">
                                                <!-- Jenis Booster -->
                                                <div class="w-1/2">
                                                    <label class="block text-[8px] text-slate-400 font-semibold mb-0.5">Jenis Booster</label>
                                                    <select onchange="saveBoosterData({{ $content->id }})"
                                                            class="booster-type w-full bg-slate-950 border border-slate-800 focus:border-amber-500 rounded px-1.5 py-1 text-[11px] text-slate-200 focus:outline-none">
                                                        <option value="VIEWS" {{ (is_array($booster) ? ($booster['type'] ?? '') : $booster->type) == 'VIEWS' ? 'selected' : '' }}>Views</option>
                                                        <option value="LIKE" {{ (is_array($booster) ? ($booster['type'] ?? '') : $booster->type) == 'LIKE' ? 'selected' : '' }}>Like</option>
                                                    </select>
                                                </div>
                                
                                                <!-- Nominal Booster (Rp) -->
                                                <div class="w-1/2">
                                                    <label class="block text-[8px] text-slate-400 font-semibold mb-0.5">Nominal (Rp)</label>
                                                    <div class="relative">
                                                        <span class="absolute left-1.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-500">Rp</span>
                                                        <input type="number" 
                                                               value="{{ is_array($booster) ? ($booster['cost'] ?? '') : $booster->cost }}" 
                                                               onchange="saveBoosterData({{ $content->id }})"
                                                               placeholder="0" 
                                                               class="booster-cost w-full bg-slate-950 border border-slate-800 focus:border-amber-500 rounded pl-5 pr-1.5 py-1 text-[11px] text-amber-300 focus:outline-none">
                                                    </div>
                                                </div>
                                
                                                <!-- Tombol Hapus Baris -->
                                                <button type="button" 
                                                        onclick="removeBoosterItem(this, {{ $content->id }})" 
                                                        class="self-end p-1 text-slate-500 hover:text-rose-400 transition mb-0.5" 
                                                        title="Hapus Baris">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        @empty
                                            <!-- Fallback 1 Baris Kosong Jika Belum Ada Data Booster -->
                                            <div class="booster-item flex items-center gap-1.5 p-1.5 bg-slate-900/90 rounded-lg border border-slate-800">
                                                <div class="w-1/2">
                                                    <label class="block text-[8px] text-slate-400 font-semibold mb-0.5">Jenis Booster</label>
                                                    <select onchange="saveBoosterData({{ $content->id }})"
                                                            class="booster-type w-full bg-slate-950 border border-slate-800 focus:border-amber-500 rounded px-1.5 py-1 text-[11px] text-slate-200 focus:outline-none">
                                                        <option value="VIEWS">Views</option>
                                                        <option value="LIKE">Like</option>
                                                    </select>
                                                </div>
                                                <div class="w-1/2">
                                                    <label class="block text-[8px] text-slate-400 font-semibold mb-0.5">Nominal (Rp)</label>
                                                    <div class="relative">
                                                        <span class="absolute left-1.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-500">Rp</span>
                                                        <input type="number" 
                                                               onchange="saveBoosterData({{ $content->id }})"
                                                               placeholder="0" 
                                                               class="booster-cost w-full bg-slate-950 border border-slate-800 focus:border-amber-500 rounded pl-5 pr-1.5 py-1 text-[11px] text-amber-300 focus:outline-none">
                                                    </div>
                                                </div>
                                                <button type="button" 
                                                        onclick="removeBoosterItem(this, {{ $content->id }})" 
                                                        class="self-end p-1 text-slate-500 hover:text-rose-400 transition mb-0.5" 
                                                        title="Hapus Baris">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Tombol Pemicu Modal Detail & Live Grafik -->
                    <button onclick="openDetailModal({{ json_encode($content) }})" 
                            class="w-full mt-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-indigo-400 hover:text-indigo-300 border border-slate-700/80 rounded-xl text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                        <i data-lucide="eye" class="w-3.5 h-3.5"></i> Lihat Detail & Live Grafik
                    </button>

                    <!-- Footer Status Tanggal Upload -->
                    <div class="pt-2.5 mt-2.5 border-t border-slate-800 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500 flex items-center gap-1">
                            <i data-lucide="upload-cloud" class="w-3 h-3"></i> Status Upload:
                        </span>
                        <span class="font-medium text-emerald-400" id="uploaded_at_display-{{ $content->id }}">
                            {{ $content->uploaded_at ? $content->uploaded_at->format('d M Y, H:i') : 'Belum Terupload' }}
                        </span>
                    </div>

                </div>
                @empty
                <div class="col-span-full text-center py-10 bg-slate-800/30 rounded-2xl border border-slate-800">
                    <i data-lucide="folder-open" class="w-8 h-8 mx-auto mb-2 opacity-40 text-slate-400"></i>
                    <p class="text-slate-400 text-xs">Tidak ada konten yang ditemukan.</p>
                </div>
                @endforelse
            </div>

            <!-- Pagination Links dengan Membawa Seluruh Query Filter -->
            @if($contents->hasPages())
                <div class="mt-6">
                    {{ $contents->appends(request()->query())->links() }}
                </div>
            @endif

        </main>
    </div>

    @include('components.modal-add-content')

    <!-- Modal Detail & Live Analytics -->
    <div id="detailModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl w-full max-w-5xl max-h-[90vh] overflow-y-auto shadow-2xl p-6 relative">
            
            <!-- Header Modal -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-800 mb-6">
                <div>
                    <h3 id="modal-title" class="text-lg sm:text-xl font-bold text-white">Detail Konten</h3>
                    <p id="modal-branch-editor" class="text-xs text-slate-400 mt-0.5">Cabang - Editor</p>
                </div>
                <button onclick="closeDetailModal()" class="p-2 text-slate-400 hover:text-white bg-slate-800 rounded-xl transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Stepper Progress Pipeline Konten -->
            <div class="mb-8 bg-slate-950/60 p-4 rounded-xl border border-slate-800">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Progress Pipeline Konten</h4>
                <div id="pipeline-stepper" class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-center text-xs">
                    <!-- Direct Injected via JS -->
                </div>
            </div>

            <!-- Body Layout Grid: Left (Video Player) & Right (Live Chart Analytics) -->
            <div id="uploaded-content-section" class="grid grid-cols-1 lg:grid-cols-12 gap-6 hidden">
                
                <!-- Kiri: Preview Video Embed (5 Cols) -->
                <div class="lg:col-span-5 bg-slate-950 p-3 rounded-xl border border-slate-800 flex flex-col items-center justify-center min-h-[380px]">
                    <h4 class="text-xs font-bold text-slate-400 mb-2 self-start flex items-center gap-1.5">
                        <i data-lucide="video" class="w-4 h-4 text-indigo-400"></i> Video Preview
                    </h4>
                    <div id="modal-video-container" class="w-full flex justify-center">
                        <!-- Embed TikTok Iframe Injected via JS -->
                    </div>
                </div>

                <!-- Kanan: Live Graphic Analytics (7 Cols) -->
                <div class="lg:col-span-7 bg-slate-950 p-4 rounded-xl border border-slate-800 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="text-xs font-bold text-slate-400 flex items-center gap-1.5">
                                <i data-lucide="line-chart" class="w-4 h-4 text-emerald-400"></i> Performance Analytics (Live)
                            </h4>
                            <span class="px-2 py-0.5 text-[10px] bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-full animate-pulse flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Live Data
                            </span>
                        </div>

                        <!-- Summary Cards -->
                        <div class="grid grid-cols-4 gap-2 mb-4 text-center">
                            <div class="bg-slate-900/80 p-2 rounded-lg border border-slate-800">
                                <span class="text-[9px] text-slate-400 font-semibold block">Views</span>
                                <span id="chart-card-views" class="text-xs sm:text-sm font-bold text-sky-400">0</span>
                            </div>
                            <div class="bg-slate-900/80 p-2 rounded-lg border border-slate-800">
                                <span class="text-[9px] text-slate-400 font-semibold block">Likes</span>
                                <span id="chart-card-likes" class="text-xs sm:text-sm font-bold text-rose-400">0</span>
                            </div>
                            <div class="bg-slate-900/80 p-2 rounded-lg border border-slate-800">
                                <span class="text-[9px] text-slate-400 font-semibold block">Komen</span>
                                <span id="chart-card-comments" class="text-xs sm:text-sm font-bold text-emerald-400">0</span>
                            </div>
                            <div class="bg-slate-900/80 p-2 rounded-lg border border-slate-800">
                                <span class="text-[9px] text-slate-400 font-semibold block">Shares</span>
                                <span id="chart-card-shares" class="text-xs sm:text-sm font-bold text-amber-400">0</span>
                            </div>
                        </div>

                        <!-- Canvas Graphic Chart -->
                        <div class="relative h-[220px] w-full">
                            <canvas id="statsChart"></canvas>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Status Placeholder jika Konten Belum Upload -->
            <div id="unuploaded-content-section" class="py-12 text-center bg-slate-950/40 rounded-xl border border-slate-800/80">
                <i data-lucide="clock" class="w-10 h-10 text-amber-400 mx-auto mb-2 opacity-80"></i>
                <h4 class="text-sm font-bold text-slate-200">Konten Masih Dalam Process / Progress</h4>
                <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">Selesaikan seluruh pipeline produksi hingga status centang **UPLOADED** aktif untuk membuka live grafik & embed player.</p>
            </div>

        </div>
    </div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // Interval Auto-Polling (30 Detik)
        const AUTO_POLLING_INTERVAL = 30000;
        let currentChart = null;

        // Init Lucide Icons & Auto-Polling saat halaman dimuat
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Jalankan Auto Polling Realtime
            startLiveStatsPolling();
        });

        /* --- DETAIL MODAL & LIVE GRAPHIC CONTROLLER --- */
        function openDetailModal(content) {
            document.getElementById('modal-title').innerText = content.title || 'Tanpa Judul';
            document.getElementById('modal-branch-editor').innerText = `${content.branch?.name || 'Cabang -'} • Editor: ${content.editor?.name || 'Belum diatur'}`;

            // 1. Render Stepper Pipeline Progress
            renderPipelineStepper(content);

            const uploadedSection = document.getElementById('uploaded-content-section');
            const unuploadedSection = document.getElementById('unuploaded-content-section');

            // 2. Cek apakah video sudah terupload
            if (content.is_uploaded && content.tiktok_link) {
                uploadedSection.classList.remove('hidden');
                unuploadedSection.classList.add('hidden');

                // Extract Video ID
                const match = content.tiktok_link.match(/(\d{15,20})/);
                const videoId = match ? match[1] : null;

                // Render TikTok Player Embed
                const videoContainer = document.getElementById('modal-video-container');
                if (videoId) {
                    videoContainer.innerHTML = `
                        <iframe src="https://www.tiktok.com/embed/v2/${videoId}" 
                                class="w-full max-w-[260px] h-[360px] rounded-xl border-0 shadow-lg" 
                                allowfullscreen 
                                scrolling="no">
                        </iframe>`;
                } else {
                    videoContainer.innerHTML = `<span class="text-xs text-slate-500">URL TikTok tidak valid</span>`;
                }

                // Render Stats Summary Card
                document.getElementById('chart-card-views').innerText = Number(content.tiktok_views || 0).toLocaleString();
                document.getElementById('chart-card-likes').innerText = Number(content.tiktok_likes || 0).toLocaleString();
                document.getElementById('chart-card-comments').innerText = Number(content.tiktok_comments || 0).toLocaleString();
                document.getElementById('chart-card-shares').innerText = Number(content.tiktok_shares || 0).toLocaleString();

                // Render Grafik Bar Analytics Chart.js
                renderLiveChart(content);

            } else {
                uploadedSection.classList.add('hidden');
                unuploadedSection.classList.remove('hidden');
            }

            document.getElementById('detailModal').classList.remove('hidden');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.add('hidden');
        }

        function renderPipelineStepper(content) {
            const steps = [
                { label: 'Raw Received', date: content.created_at },
                { label: 'On Process', date: content.edit_started_at },
                { label: 'In Review', date: content.review_uploaded_at },
                { label: 'Stock / ACC', date: content.approved_at },
                { label: 'Uploaded', date: content.uploaded_at }
            ];

            const stepperContainer = document.getElementById('pipeline-stepper');
            stepperContainer.innerHTML = '';

            steps.forEach((step) => {
                const isDone = !!step.date;
                const formattedDate = step.date ? new Date(step.date).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'Belum';

                stepperContainer.innerHTML += `
                    <div class="p-2.5 rounded-lg border ${isDone ? 'bg-indigo-950/40 border-indigo-500/30 text-indigo-300' : 'bg-slate-900 border-slate-800 text-slate-500'} transition">
                        <div class="flex items-center justify-center gap-1 font-bold mb-1">
                            <i data-lucide="${isDone ? 'check-circle-2' : 'circle'}" class="w-3.5 h-3.5 ${isDone ? 'text-indigo-400' : 'text-slate-600'}"></i>
                            <span>${step.label}</span>
                        </div>
                        <span class="text-[10px] block opacity-80">${formattedDate}</span>
                    </div>
                `;
            });
        }

        function renderLiveChart(content) {
            const ctx = document.getElementById('statsChart').getContext('2d');

            if (currentChart) {
                currentChart.destroy();
            }

            currentChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Views', 'Likes', 'Comments', 'Shares'],
                    datasets: [{
                        label: 'Jumlah Realtime',
                        data: [
                            content.tiktok_views || 0,
                            content.tiktok_likes || 0,
                            content.tiktok_comments || 0,
                            content.tiktok_shares || 0
                        ],
                        backgroundColor: [
                            'rgba(56, 189, 248, 0.6)',  // Sky Blue (Views)
                            'rgba(244, 63, 94, 0.6)',   // Rose (Likes)
                            'rgba(16, 185, 129, 0.6)',  // Emerald (Comments)
                            'rgba(245, 158, 11, 0.6)'   // Amber (Shares)
                        ],
                        borderColor: [
                            '#38bdf8',
                            '#f43f5e',
                            '#10b981',
                            '#f59e0b'
                        ],
                        borderWidth: 1.5,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: { color: '#94a3b8', font: { size: 10 } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#94a3b8', font: { size: 10, weight: 'bold' } }
                        }
                    }
                }
            });
        }

        /* --- AUTO POLLING LIVE METRICS --- */
        function startLiveStatsPolling() {
            setInterval(() => {
                refreshAllStatsAJAX();
            }, AUTO_POLLING_INTERVAL);
        }

        /* --- MANAJEMEN BOOSTER --- */
        function toggleBoosterFields(contentId, isChecked) {
            const fieldsContainer = document.getElementById(`booster-fields-${contentId}`);
            const btnAddHeader = document.getElementById(`btn-add-booster-${contentId}`);
            const badge = document.getElementById(`booster-badge-${contentId}`);
            
            if (isChecked) {
                fieldsContainer?.classList.remove('hidden');
                btnAddHeader?.classList.remove('hidden');
                badge?.classList.remove('hidden');
            } else {
                fieldsContainer?.classList.add('hidden');
                btnAddHeader?.classList.add('hidden');
                badge?.classList.add('hidden');
            }

            saveBoosterData(contentId);
        }
        
        function addBoosterItem(contentId) {
            const listContainer = document.getElementById(`booster-list-${contentId}`);
            if (!listContainer) return;
        
            const newItemHtml = `
                <div class="booster-item flex items-center gap-1.5 p-1.5 bg-slate-900/90 rounded-lg border border-slate-800">
                    <div class="w-1/2">
                        <label class="block text-[8px] text-slate-400 font-semibold mb-0.5">Jenis Booster</label>
                        <select onchange="saveBoosterData(${contentId})"
                                class="booster-type w-full bg-slate-950 border border-slate-800 focus:border-amber-500 rounded px-1.5 py-1 text-[11px] text-slate-200 focus:outline-none">
                            <option value="VIEWS">Views</option>
                            <option value="LIKE">Like</option>
                        </select>
                    </div>
                    
                    <div class="w-1/2">
                        <label class="block text-[8px] text-slate-400 font-semibold mb-0.5">Nominal (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-1.5 top-1/2 -translate-y-1/2 text-[9px] text-slate-500">Rp</span>
                            <input type="number" 
                                   onchange="saveBoosterData(${contentId})"
                                   placeholder="0" 
                                   class="booster-cost w-full bg-slate-950 border border-slate-800 focus:border-amber-500 rounded pl-5 pr-1.5 py-1 text-[11px] text-amber-300 focus:outline-none">
                        </div>
                    </div>
                    
                    <button type="button" 
                            onclick="removeBoosterItem(this, ${contentId})" 
                            class="self-end p-1 text-slate-500 hover:text-rose-400 transition mb-0.5" 
                            title="Hapus Baris">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            `;
        
            listContainer.insertAdjacentHTML('beforeend', newItemHtml);
        
            if (typeof lucide !== 'undefined' && lucide.createIcons) {
                lucide.createIcons();
            }

            saveBoosterData(contentId);
        }
        
        function removeBoosterItem(buttonElement, contentId) {
            const item = buttonElement.closest('.booster-item');
            if (item) {
                item.remove();
                saveBoosterData(contentId);
            }
        }

        function saveBoosterData(contentId) {
            const isBoosterChecked = document.getElementById(`is-booster-toggle-${contentId}`)?.checked ? 1 : 0;
            const listContainer = document.getElementById(`booster-list-${contentId}`);
            
            const boosters = [];
            if (listContainer) {
                const items = listContainer.querySelectorAll('.booster-item');
                items.forEach((item) => {
                    const type = item.querySelector('.booster-type')?.value;
                    const cost = item.querySelector('.booster-cost')?.value;
                    if (type) {
                        boosters.push({ type: type, cost: cost || 0 });
                    }
                });
            }

            const payload = {
                contents: {
                    [contentId]: {
                        is_booster: isBoosterChecked,
                        boosters: boosters
                    }
                }
            };

            fetch(`/contents/${contentId}/booster`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    console.error('Gagal menyimpan data booster:', data.message);
                }
            })
            .catch(err => console.error('Error:', err));
        }

        /* --- MANAJEMEN TIKTOK EMBED & STATS --- */
        function loadTikTokIframe(id, videoId) {
            const wrapper = document.getElementById(`tiktok-embed-wrapper-${id}`);
            if (wrapper && videoId) {
                wrapper.innerHTML = `
                    <iframe 
                        src="https://www.tiktok.com/embed/v2/${videoId}" 
                        class="w-full max-w-[280px] h-[440px] rounded-xl border-0 mx-auto shadow-inner"
                        loading="lazy"
                        allowfullscreen 
                        scrolling="no"
                        allow="encrypted-media;">
                    </iframe>
                `;
            }
        }
        
        function fetchTikTokStats(id, link) {
            if (!link || link.trim() === '') return;
        
            const icon = document.getElementById(`icon-refresh-${id}`);
            if (icon) icon.classList.add('animate-spin');
        
            const match = link.match(/(\d{15,20})/);
            const videoId = match ? match[1] : null;
        
            if (videoId) {
                loadTikTokIframe(id, videoId);
            }
        
            fetch(`/contents/${id}/fetch-tiktok-stats`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ tiktok_link: link })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.stats) {
                    document.getElementById(`stat-views-${id}`).innerText = data.stats.views;
                    document.getElementById(`stat-likes-${id}`).innerText = data.stats.likes;
                    document.getElementById(`stat-comments-${id}`).innerText = data.stats.comments;
                    document.getElementById(`stat-shares-${id}`).innerText = data.stats.shares;
                }
            })
            .finally(() => {
                if (icon) icon.classList.remove('animate-spin');
            });
        }

        function refreshSingleStatsAJAX(id) {
            const inputLink = document.getElementById(`tiktok-input-${id}`).value;
            if (inputLink) {
                fetchTikTokStats(id, inputLink);
            }
        }

        function refreshAllStatsAJAX() {
            const icon = document.getElementById('icon-refresh-all');
            const btn = document.getElementById('btn-refresh-all');

            if (icon) icon.classList.add('animate-spin');
            if (btn) btn.disabled = true;

            fetch(`/contents/refresh-all-tiktok-stats`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    Object.keys(data.data).forEach(id => {
                        const stats = data.data[id];
                        if (document.getElementById(`stat-views-${id}`)) {
                            document.getElementById(`stat-views-${id}`).innerText = stats.views;
                            document.getElementById(`stat-likes-${id}`).innerText = stats.likes;
                            document.getElementById(`stat-comments-${id}`).innerText = stats.comments;
                            document.getElementById(`stat-shares-${id}`).innerText = stats.shares;
                        }
                    });
                }
            })
            .finally(() => {
                if (icon) icon.classList.remove('animate-spin');
                if (btn) btn.disabled = false;
            });
        }

        /* --- KONTROL UMUM & UTILITY --- */
        function deleteContent(id) {
            if (confirm('Apakah Anda yakin ingin menghapus konten ini? Data yang dihapus tidak dapat dikembalikan.')) {
                fetch(`/contents/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const card = document.getElementById(`content-card-${id}`);
                        if (card) {
                            card.style.transition = 'all 0.3s ease';
                            card.style.opacity = '0';
                            card.style.transform = 'scale(0.9)';
                            setTimeout(() => card.remove(), 300);
                        }
                    } else {
                        alert('Gagal menghapus konten.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Terjadi kesalahan sistem.');
                });
            }
        }

        function toggleCollapse(elementId, iconId) {
            const el = document.getElementById(elementId);
            const icon = document.getElementById(iconId);
            if (el.classList.contains('hidden')) {
                el.classList.remove('hidden');
                if (icon) icon.style.transform = 'rotate(180deg)';
            } else {
                el.classList.add('hidden');
                if (icon) icon.style.transform = 'rotate(0deg)';
            }
        }

        function getNowISO() {
            const now = new Date();
            now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
            return now.toISOString().slice(0, 16);
        }

        function setNow(id, fieldName) {
            const nowIso = getNowISO();
            const inputEl = document.getElementById(`${fieldName}-${id}`);
            if (inputEl) {
                inputEl.value = nowIso;
                updateField(id, fieldName, nowIso);
            }
        }

        function toggleUploaded(id, isChecked) {
            const tiktokContainer = document.getElementById(`tiktok-container-${id}`);
            const tiktokInput = document.getElementById(`tiktok-input-${id}`);

            if (isChecked) {
                tiktokContainer.classList.remove('hidden');
                setTimeout(() => tiktokInput.focus(), 100);
            } else {
                tiktokContainer.classList.add('hidden');
            }

            fetch(`/contents/${id}/toggle-uploaded`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ is_uploaded: isChecked })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById(`uploaded_at_display-${id}`).innerText = data.uploaded_at || 'Belum Terupload';
                    if (isChecked) {
                        document.getElementById(`status-${id}`).value = 'UPLOADED';
                    }
                }
            });
        }

        function updateField(id, fieldName, value) {
            fetch(`/contents/${id}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ [fieldName]: value })
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    console.error('Gagal update data');
                }
            });
        }

        function openModal() { document.getElementById('contentModal').classList.remove('hidden'); }
        function closeModal() { document.getElementById('contentModal').classList.add('hidden'); }
    </script>
</body>
</html>
<header class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8 pb-4 border-b border-slate-200 dark:border-slate-800 transition-colors duration-200">
    <div>
        <h2 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Overview Dashboard</h2>
        <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Ringkasan operasional tim produksi konten & performa iklan.</p>
    </div>
    
    <div class="flex flex-wrap items-center gap-3">
        <!-- Theme Toggle Button -->
        <button id="themeToggle" onclick="toggleTheme()" class="p-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-xl transition active:scale-95" title="Ganti Mode Tampilan">
            <i id="themeIcon" data-lucide="moon" class="w-4 h-4"></i>
        </button>

        <!-- Action Buttons -->
        <button onclick="openModal()" class="flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-medium text-sm rounded-xl transition shadow-lg shadow-indigo-600/20 active:scale-95">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Konten</span>
        </button>

        <button onclick="exportPdf()" class="flex items-center gap-2 px-4 py-2.5 bg-red-600 hover:bg-red-500 text-white font-medium text-sm rounded-xl transition shadow-lg shadow-red-600/20 active:scale-95">
            <i data-lucide="file-text" class="w-4 h-4"></i>
            <span>Laporan PDF</span>
        </button>

        <button onclick="exportExcel()" class="flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-sm rounded-xl transition shadow-lg shadow-emerald-600/20 active:scale-95">
            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
            <span>Laporan Excel</span>
        </button>
    </div>
</header>

<!-- JavaScript untuk Toggle Dark Mode & Persistensi Preference -->
<script>
    function updateThemeIcon(isDark) {
        const icon = document.getElementById('themeIcon');
        if (icon) {
            icon.setAttribute('data-lucide', isDark ? 'sun' : 'moon');
            if (window.lucide) {
                lucide.createIcons();
            }
        }
    }

    function toggleTheme() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        updateThemeIcon(isDark);
    }

    // Inisialisasi tema saat halaman dimuat
    (function initTheme() {
        const savedTheme = localStorage.getItem('theme');
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        const isDark = savedTheme === 'dark' || (!savedTheme && systemPrefersDark);
        
        if (isDark) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        
        updateThemeIcon(isDark);
    })();
</script>
<div class="relative">
    <!-- Topbar Mobile Only -->
    <header class="md:hidden flex items-center justify-between px-4 py-3 bg-slate-950 border-b border-slate-800 sticky top-0 z-30">
        <div class="flex items-center gap-3">
            <div class="p-1.5 bg-indigo-600 rounded-lg shadow-md shadow-indigo-600/30">
                <i data-lucide="video" class="w-5 h-5 text-white"></i>
            </div>
            <div>
                <h1 class="font-bold text-base leading-tight text-white tracking-wide">OtakKontenDev</h1>
            </div>
        </div>

        <!-- Tombol Hamburger (Panggil function JS) -->
        <button 
            type="button" 
            onclick="toggleSidebar()" 
            class="p-2 text-slate-400 hover:text-white hover:bg-slate-800/60 rounded-xl transition focus:outline-none"
            aria-label="Toggle Navigation">
            <i data-lucide="menu" id="icon-menu-open" class="w-6 h-6"></i>
            <i data-lucide="x" id="icon-menu-close" class="w-6 h-6 hidden"></i>
        </button>
    </header>

    <!-- Overlay Backdrop -->
    <div 
        id="sidebar-overlay"
        onclick="toggleSidebar()" 
        class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-40 hidden md:hidden transition-opacity">
    </div>

    <!-- Sidebar Container -->
    <aside 
        id="main-sidebar"
        class="fixed md:sticky top-0 left-0 z-50 w-64 bg-slate-950 border-r border-slate-800 flex flex-col justify-between shrink-0 h-screen transition-transform duration-300 ease-in-out -translate-x-full md:translate-x-0">
        
        <div class="p-6 overflow-y-auto">
            <!-- Header Sidebar -->
            <div class="flex items-center justify-between mb-8">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-indigo-600 rounded-xl shadow-lg shadow-indigo-600/30">
                        <i data-lucide="video" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="font-bold text-lg leading-tight text-white tracking-wide">OtakKontenDev</h1>
                        <p class="text-xs text-slate-400">Manajemen Konten dan Booster</p>
                    </div>
                </div>

                <!-- Close Button khusus Mobile -->
                <button type="button" onclick="toggleSidebar()" class="md:hidden p-1.5 text-slate-400 hover:text-white rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Navigation Menu -->
            <nav class="space-y-1">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-indigo-600/10 text-indigo-400 border border-indigo-500/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-slate-200' }} rounded-xl transition">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    Dashboard
                </a>
                <a href="{{ route('contents.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium {{ request()->routeIs('contents.index') ? 'bg-indigo-600/10 text-indigo-400 border border-indigo-500/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-slate-200' }} rounded-xl transition">
                    <i data-lucide="film" class="w-5 h-5"></i>
                    Daftar Konten dan Booster
                </a>
                <a href="{{ route('live-boosters.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-400 hover:bg-slate-800/50 hover:text-slate-200 rounded-xl transition">
                    <i data-lucide="radio" class="w-5 h-5"></i>
                    Live Booster
                </a>
                @if(auth()->user()->role === 'admin')
                <a href="{{ route('branches.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-400 hover:bg-slate-800/50 hover:text-slate-200 rounded-xl transition">
                    <i data-lucide="building-2" class="w-5 h-5"></i>
                    Cabang
                </a>
                <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-400 hover:bg-slate-800/50 hover:text-slate-200 rounded-xl transition">
                    <i data-lucide="users" class="w-5 h-5"></i>
                    Users
                </a>
                @endif
            </nav>
        </div>

        <!-- User Profile & Logout -->
        <div class="p-4 border-t border-slate-800 bg-slate-950/50">
            <div class="flex items-center justify-between px-2 py-1">
                <div class="flex items-center gap-3 overflow-hidden">
                    <div class="w-9 h-9 rounded-full bg-indigo-500/20 border border-indigo-500/30 flex items-center justify-center font-bold text-indigo-400 shrink-0">
                        {{ substr(Auth::user()->name ?? 'F', 0, 1) }}
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-sm font-semibold truncate text-white">{{ Auth::user()->name ?? 'Farid Syifa' }}</p>
                        <p class="text-xs text-slate-400 truncate">{{ Auth::user()->email ?? 'admin@gmail.com' }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition" title="Logout">
                        <i data-lucide="log-out" class="w-5 h-5"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>

<!-- Script Toggle Vanilla JS -->
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('main-sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const iconOpen = document.getElementById('icon-menu-open');
        const iconClose = document.getElementById('icon-menu-close');

        if (sidebar && overlay) {
            const isHidden = sidebar.classList.contains('-translate-x-full');
            
            if (isHidden) {
                // Buka Sidebar
                sidebar.classList.remove('-translate-x-full');
                sidebar.classList.add('translate-x-0');
                overlay.classList.remove('hidden');
                if (iconOpen) iconOpen.classList.add('hidden');
                if (iconClose) iconClose.classList.remove('hidden');
            } else {
                // Tutup Sidebar
                sidebar.classList.remove('translate-x-0');
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                if (iconOpen) iconOpen.classList.remove('hidden');
                if (iconClose) iconClose.classList.add('hidden');
            }
        }
    }
</script>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OtakKontenDev - ContentHub Platform</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex flex-col justify-between selection:bg-indigo-500 selection:text-white">

    <!-- Header Navigation -->
    <header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur-md sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <a href="#welcome" class="flex items-center gap-3">
                <div class="p-2 bg-indigo-500/10 border border-indigo-500/20 rounded-xl">
                    <i data-lucide="code-2" class="w-6 h-6 text-indigo-400"></i>
                </div>
                <span class="text-xl font-extrabold text-white tracking-tight">
                    OtakKonten<span class="text-indigo-400">Dev</span>
                </span>
            </a>
            
            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-400">
                <a href="#welcome" class="hover:text-indigo-400 transition">Beranda</a>
                <a href="#terms" class="hover:text-indigo-400 transition">Terms of Service</a>
                <a href="#privacy" class="hover:text-indigo-400 transition">Privacy Policy</a>
            </nav>

            <a href="{{ route('login') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl transition shadow-lg shadow-indigo-600/20 flex items-center gap-2">
                <span>Masuk Dashboard</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>
    </header>

    <main class="flex-1">
        
        <!-- SECTION 1: HERO / WELCOME PAGE -->
        <section id="welcome" class="py-20 px-4 sm:px-6 max-w-5xl mx-auto text-center space-y-6">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-indigo-500/10 border border-indigo-500/20 rounded-full text-indigo-400 text-xs font-semibold uppercase tracking-wider">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Internal Content Operations
            </div>
            
            <h1 class="text-4xl sm:text-6xl font-extrabold text-white tracking-tight leading-tight">
                Kelola Pipeline & Analitik Konten <br class="hidden sm:inline">
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 via-purple-400 to-pink-400">
                    OtakKonten ContentHub
                </span>
            </h1>

            <p class="text-slate-400 text-base sm:text-lg max-w-2xl mx-auto">
                Platform privat terintegrasi untuk mengelola jadwal rilis, inventarisasi stok video produksi, dan monitoring analitik campaign TikTok internal OtakKontenDev.
            </p>

            <div class="pt-4 flex flex-wrap justify-center gap-4">
                <a href="{{ route('login') }}" class="px-6 py-3.5 bg-indigo-600 hover:bg-indigo-500 text-white font-semibold rounded-xl transition shadow-xl shadow-indigo-600/25 flex items-center gap-2">
                    <span>Akses Sistem Internal</span>
                    <i data-lucide="lock" class="w-4 h-4"></i>
                </a>
            </div>

            <!-- Highlights Grid -->
            <div class="grid md:grid-cols-3 gap-6 pt-16 text-left">
                <div class="p-6 bg-slate-800/40 border border-slate-800 rounded-2xl">
                    <i data-lucide="calendar" class="w-8 h-8 text-indigo-400 mb-4"></i>
                    <h3 class="text-lg font-bold text-white mb-2">Workflow & Scheduling</h3>
                    <p class="text-slate-400 text-sm">Organisasi draf, status produksi dari RAW hingga Siap Upload dalam satu sistem terpusat.</p>
                </div>

                <div class="p-6 bg-slate-800/40 border border-slate-800 rounded-2xl">
                    <i data-lucide="bar-chart-3" class="w-8 h-8 text-purple-400 mb-4"></i>
                    <h3 class="text-lg font-bold text-white mb-2">TikTok API Integration</h3>
                    <p class="text-slate-400 text-sm">Pemantauan otomatis data metriks dan penayangan video langsung dari API resmi TikTok.</p>
                </div>

                <div class="p-6 bg-slate-800/40 border border-slate-800 rounded-2xl">
                    <i data-lucide="zap" class="w-8 h-8 text-pink-400 mb-4"></i>
                    <h3 class="text-lg font-bold text-white mb-2">Booster Tracking</h3>
                    <p class="text-slate-400 text-sm">Pencatatan dan analisis efektivitas biaya promosi campaign per cabang usaha.</p>
                </div>
            </div>
        </section>

        <hr class="border-slate-800 max-w-6xl mx-auto my-12">

        <!-- SECTION 2: TERMS OF SERVICE -->
        <section id="terms" class="py-12 px-4 sm:px-6 max-w-4xl mx-auto space-y-6">
            <div class="space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400">Legal Standard</span>
                <h2 class="text-3xl font-bold text-white">Terms of Service (Ketentuan Layanan)</h2>
                <p class="text-xs text-slate-500">Terakhir diperbarui: {{ date('d F Y') }}</p>
            </div>

            <div class="bg-slate-800/30 border border-slate-800 rounded-2xl p-6 sm:p-8 text-slate-300 text-sm space-y-4 leading-relaxed">
                <h3 class="text-base font-semibold text-white">1. Penggunaan Internal</h3>
                <p>Platform **OtakKonten ContentHub** merupakan aplikasi internal yang dikembangkan khusus untuk tim terotorisasi **OtakKontenDev**. Aplikasi ini tidak ditujukan untuk penggunaan publik secara umum.</p>

                <h3 class="text-base font-semibold text-white">2. Integrasi Pihak Ketiga (TikTok API)</h3>
                <p>Layanan kami menggunakan TikTok Developer API untuk membaca metadata dan metriks analitik dari akun resmi yang kami kelola. Pengguna wajib mematuhi seluruh Syarat & Ketentuan yang ditetapkan oleh TikTok Developer Terms.</p>

                <h3 class="text-base font-semibold text-white">3. Kerahasiaan Data</h3>
                <p>Pengguna terdaftar dilarang menyebarluaskan kredensial akun, data analitik internal, atau informasi strategi pemasaran yang ada di dalam aplikasi ini kepada pihak luar tanpa izin resmi.</p>
            </div>
        </section>

        <hr class="border-slate-800 max-w-6xl mx-auto my-12">

        <!-- SECTION 3: PRIVACY POLICY -->
        <section id="privacy" class="py-12 px-4 sm:px-6 max-w-4xl mx-auto space-y-6 mb-16">
            <div class="space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400">Data Protection</span>
                <h2 class="text-3xl font-bold text-white">Privacy Policy (Kebijakan Privasi)</h2>
                <p class="text-xs text-slate-500">Terakhir diperbarui: {{ date('d F Y') }}</p>
            </div>

            <div class="bg-slate-800/30 border border-slate-800 rounded-2xl p-6 sm:p-8 text-slate-300 text-sm space-y-4 leading-relaxed">
                <h3 class="text-base font-semibold text-white">1. Pengumpulan Data</h3>
                <p>Kami mengumpulkan informasi terbatas berupa email pengguna untuk autentikasi sistem internal, serta data performa video (seperti jumlah penayangan, suka, dan interaksi) melalui TikTok Developer API.</p>

                <h3 class="text-base font-semibold text-white">2. Penggunaan Informasi</h3>
                <p>Data yang didapat melalui integrasi API hanya digunakan secara eksklusif untuk kebutuhan pelaporan performa internal, evaluasi konten, dan efisiensi kampanye promosi di lingkungan OtakKontenDev.</p>

                <h3 class="text-base font-semibold text-white">3. Keamanan Data & Perlindungan Pihak Ketiga</h3>
                <p>Kami mengimplementasikan enkripsi dan standar keamanan ketat. Kami <strong>tidak pernah menjual, menyewakan, atau membagikan</strong> data pribadi maupun data analitik TikTok pengguna kepada pihak ketiga mana pun.</p>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800 bg-slate-950 py-8 text-center text-xs text-slate-500 font-mono">
        <div class="max-w-6xl mx-auto px-4 space-y-3">
            <p>&copy; {{ date('Y') }} OtakKontenDev. All rights reserved.</p>
            <div class="flex justify-center gap-4 text-slate-400">
                <a href="#terms" class="hover:underline">Terms of Service</a>
                <span>•</span>
                <a href="#privacy" class="hover:underline">Privacy Policy</a>
            </div>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
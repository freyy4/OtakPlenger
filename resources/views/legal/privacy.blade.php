<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - OtakPlengerDev</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex flex-col justify-between">

    <header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur-md sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2">
                <i data-lucide="code-2" class="w-6 h-6 text-indigo-400"></i>
                <span class="text-lg font-extrabold text-white">OtakPlenger<span class="text-indigo-400">Dev</span></span>
            </a>
            <a href="{{ route('terms') }}" class="text-xs text-slate-400 hover:text-indigo-400">&larr; Terms of Service</a>
        </div>
    </header>

    <main class="py-12 px-4 max-w-4xl mx-auto space-y-6 flex-1">
        <div class="space-y-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400">Data Protection</span>
            <h1 class="text-3xl font-bold text-white">Privacy Policy</h1>
            <p class="text-xs text-slate-500">Terakhir diperbarui: {{ date('d F Y') }}</p>
        </div>

        <div class="bg-slate-800/40 border border-slate-800 rounded-2xl p-6 sm:p-8 text-slate-300 text-sm space-y-4 leading-relaxed">
            <h3 class="text-base font-semibold text-white">1. Pengumpulan Data</h3>
            <p>Kami mengumpulkan data terbatas berupa alamat email untuk otentikasi akun internal serta data performa video (penayangan, interaksi, dan biaya booster) yang ditarik melalui TikTok Developer API.</p>

            <h3 class="text-base font-semibold text-white">2. Penggunaan Informasi</h3>
            <p>Seluruh data yang diperoleh melalui API hanya digunakan secara eksklusif untuk kebutuhan pelaporan analitik internal, evaluasi jadwal unggah, dan peninjauan efektivitas campaign tim OtakPlengerDev.</p>

            <h3 class="text-base font-semibold text-white">3. Keamanan & Perlindungan Data</h3>
            <p>Kami menerapkan standar enkripsi untuk melindungi data. Kami <strong>tidak pernah menjual, menyewakan, atau membagikan</strong> data pribadi maupun data analitik TikTok kepada pihak ketiga mana pun.</p>
        </div>
    </main>

    <footer class="border-t border-slate-800 bg-slate-950 py-6 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} OtakPlengerDev. All rights reserved.
    </footer>

    <script>lucide.createIcons();</script>
</body>
</html>
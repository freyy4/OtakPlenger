<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Rencanakan ide, atur jadwal, dan pantau performa konten bisnis Anda dalam satu workspace bersama KontenPro.">
    <meta name="theme-color" content="#183f35">
    <title>KontenPro — Konten terencana, bisnis berkembang.</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body>
<a class="skip-link" href="#main">Langsung ke konten</a>
<header class="header wrap">
    <a class="logo" href="{{ url('/') }}" aria-label="KontenPro beranda"><span class="logo-mark">k<span>✦</span></span>konten<span>pro.</span></a>
    <nav aria-label="Navigasi utama"><a href="#fitur">Fitur</a><a href="#cara-kerja">Cara kerja</a><a href="#untuk-siapa">Untuk siapa</a><a href="#faq">FAQ</a></nav>
    <div class="header-actions">@auth<a class="button small" href="{{ route('dashboard') }}">Buka dashboard <span>↗</span></a>@else<a class="login" href="{{ route('login') }}">Masuk</a><a class="button small" href="{{ route('register') }}">Mulai sekarang <span>↗</span></a>@endauth</div>
</header>
<main id="main">
    <section class="hero wrap">
        <div class="hero-copy"><div class="eyebrow"><span class="status-dot"></span> RUANG KERJA UNTUK IDE BESAR ANDA</div>
            <h1>Konten lebih rapi.<br>Tim lebih kompak.<br><em>Bisnis makin maju.</em></h1>
            <p>Dari ide pertama sampai evaluasi performa. Kelola seluruh perjalanan konten bisnis Anda dalam satu workspace yang terorganisir.</p>
            <div class="hero-actions"><a class="button" href="{{ route(auth()->check() ? 'dashboard' : 'register') }}">Mulai perjalanan kreatif <span>↗</span></a><a class="text-link" href="#preview"><span class="play">▷</span> Jelajahi workspace</a></div>
            <div class="hero-notes"><span>✓ Semua konten, satu tempat</span><span>✓ Dibuat untuk kolaborasi</span></div>
        </div>
        <div class="hero-art" aria-label="Ilustrasi perencanaan konten">
            <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><span class="spark spark-one">✳</span><span class="spark spark-two">✦</span>
            <div class="note-card"><span class="tiny-label">IDE HARI INI</span><h3>Ide kecil.<br>Dampak <em>besar.</em></h3><span class="note-bottom">Let your ideas grow. <span>↗</span></span></div>
            <div class="schedule-card"><div class="card-head"><span class="mini-icon">▦</span><strong>Rencana konten</strong><span>•••</span></div><div class="week"><span>SEN<b>14</b></span><span>SEL<b>15</b></span><span class="selected">RAB<b>16</b></span><span>KAM<b>17</b></span><span>JUM<b>18</b></span></div><div class="scheduled-item"><span class="post-icon">◎</span><div><strong>Cerita di balik brand</strong><small>Instagram · 10.00 WIB</small></div><span class="check">✓</span></div><div class="scheduled-item"><span class="post-icon peach">▷</span><div><strong>Tips untuk audiensmu</strong><small>TikTok · 16.00 WIB</small></div><span class="check">✓</span></div></div>
            <div class="floating-tag"><span>✦</span><div><strong>Kreativitas jalan terus.</strong><small>Biar KontenPro bantu merapikan.</small></div></div>
            <span class="art-caption">LEBIH TERENCANA. LEBIH BERMAKNA.</span>
        </div>
    </section>
    <div class="platforms wrap"><span>Satu ruang untuk<br><strong>berbagai kanal Anda.</strong></span><div>◎ <b>Instagram</b></div><div>♪ <b>TikTok</b></div><div>▶ <b>YouTube</b></div><div>f <b>Facebook</b></div><span class="platform-note">Rencanakan lintas platform.<br>Tetap selaras dengan brand.</span></div>
    <section class="section wrap" id="fitur"><div class="section-top"><div><div class="eyebrow">DARI IDE KE AKSI</div><h2>Semua yang dibutuhkan.<br>Tanpa berpindah-pindah.</h2></div><p>Kurangi waktu mengurus spreadsheet.<br>Tambah ruang untuk berkarya.</p></div>
        <div class="features">
            @foreach ([['✧', 'Ide yang tidak lagi tercecer', 'Simpan inspirasi, diskusikan bersama tim, dan ubah ide terbaik menjadi rencana konten.', 'Ide konten'], ['▦', 'Jadwal yang lebih terarah', 'Lihat agenda dalam kalender. Atur jadwal posting agar setiap konten punya waktunya.', 'Kalender konten'], ['↗', 'Kenali performa konten', 'Pantau metrik dan evaluasi hasil konten sebagai bekal untuk strategi berikutnya.', 'Analitik']] as [$icon, $title, $description, $label])
            <article class="feature"><span class="feature-icon">{{ $icon }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="feature-label">{{ $label }} <span>↗</span></span></article>
            @endforeach
        </div>
    </section>
    <section class="preview-section" id="preview"><div class="wrap"><div class="center"><div class="eyebrow">SATU WORKSPACE, BANYAK KEMUNGKINAN</div><h2>Gambaran besar.<br>Hingga detail terkecil.</h2><p>Semua aktivitas konten tim, terlihat dalam satu pandangan.</p></div>
        <div class="workspace"><aside class="mock-sidebar"><div class="logo">konten<span>pro.</span></div><div class="mock-team">S <span>Studio Kreatif <small>Workspace tim</small></span></div><span class="tiny-label">KELOLA KONTEN</span><div class="mock-nav active">◈ &nbsp; Dashboard</div><div class="mock-nav">▦ &nbsp; Kalender Konten</div><div class="mock-nav">✧ &nbsp; Ide Konten</div><div class="mock-nav">▤ &nbsp; Jadwal Posting</div><div class="mock-nav">↗ &nbsp; Analitik</div><div class="mock-bottom">Ruang untuk tumbuh bersama. 🌱</div></aside><div class="mock-main"><div class="mock-top">Workspace / <strong>Dashboard</strong><span>Contoh tampilan</span></div><div class="mock-heading"><div><span class="tiny-label">LET'S MAKE SOMETHING GREAT</span><h3>Selamat pagi, tim kreatif <span>☀</span></h3><p>Ide hebat dimulai dari rencana yang terarah.</p></div><span class="mock-add">+ Konten baru</span></div><div class="mock-stats">@foreach([['Total konten','24','Konten dalam workspace'],['Terjadwal','12','Siap untuk dipublikasikan'],['Ide konten','18','Inspirasi untuk berikutnya']] as [$label,$number,$detail])<div><span>{{ $label }}</span><strong>{{ $number }}<small>↗</small></strong><small>{{ $detail }}</small></div>@endforeach</div><div class="mock-panels"><div class="mock-posts"><h4>Agenda konten <span>Minggu ini</span></h4>@foreach([['16','RAB','Cerita di balik brand','Instagram','Terjadwal'],['17','KAM','Kenalan dengan produk kita','TikTok','Draft'],['18','JUM','Tips pilihan minggu ini','Instagram','Terjadwal']] as [$day,$weekday,$title,$platform,$status])<div class="mock-row"><span class="date">{{ $day }}<small>{{ $weekday }}</small></span><div><strong>{{ $title }}</strong><small>{{ $platform }} · 10.00 WIB</small></div><span class="pill">{{ $status }}</span></div>@endforeach</div><div class="inspiration"><span>✳</span><h3>Konten bagus<br>dimulai dari<br>ide sederhana.</h3><p>Catat sekarang.<br>Kembangkan bersama.</p><span class="inspiration-bottom">Ruang ide Anda ↗</span></div></div></div></div>
    </div></section>
    <section class="section wrap" id="cara-kerja"><div class="section-top"><div><div class="eyebrow">ALUR SIMPEL, KERJA MAKSIMAL</div><h2>Lebih sedikit ribet.<br>Lebih banyak karya.</h2></div><a class="text-link" href="{{ route('register') }}">Bangun workspace Anda ↗</a></div><div class="steps">@foreach([['01','Siapkan ruang kreatif','Buat akun dan workspace untuk bisnis Anda. Ajak anggota tim untuk berkolaborasi.'],['02','Rencanakan bersama','Kumpulkan ide, siapkan caption, dan susun jadwal konten untuk setiap kanal.'],['03','Evaluasi dan berkembang','Pantau performa konten dan temukan pelajaran untuk rencana berikutnya.']] as [$number,$title,$description])<article><span>{{ $number }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p></article>@endforeach</div></section>
    <section class="audience wrap" id="untuk-siapa"><div><div class="eyebrow">DIBUAT UNTUK CARA KERJA ANDA</div><h2>Sendiri bisa.<br>Bersama lebih jauh.</h2><p>Dari bisnis yang baru merintis sampai tim dengan banyak cabang. Beri setiap ide tempat untuk berkembang.</p></div><div class="audience-list">@foreach([['01','Pemilik bisnis & UMKM','Bangun konsistensi konten di tengah kesibukan bisnis.'],['02','Social media & tim kreatif','Satukan ide dan jadwal agar semua orang searah.'],['03','Bisnis dengan banyak cabang','Kelola konten dan anggota dalam workspace yang tertata.']] as [$number,$title,$description])<div><span>{{ $number }}</span><div><h3>{{ $title }}</h3><p>{{ $description }}</p></div><span>↗</span></div>@endforeach</div></section>
    <section class="section faq wrap" id="faq"><div><div class="eyebrow">MASIH PENASARAN?</div><h2>Kenalan lebih dekat.</h2><p>Beberapa hal tentang KontenPro.</p></div><div>@foreach([['Apa itu KontenPro?','KontenPro adalah ruang kerja untuk merencanakan dan mengelola konten bisnis. Ide konten, kalender, dan analitik tersedia dalam satu aplikasi.'],['Apakah bisa digunakan bersama tim?','Ya. Anda dapat membuat workspace dan mengatur anggota beserta aksesnya agar proses perencanaan konten bisa dikerjakan bersama.'],['Apakah konten langsung dipublikasikan otomatis?','Kalender membantu Anda merencanakan jadwal posting. Publikasi konten dilakukan melalui kanal masing-masing; integrasi media sosial digunakan sesuai fitur dan izin yang tersedia.'],['Bagaimana cara memulai?','Klik Mulai sekarang, buat akun, lalu siapkan workspace bisnis Anda. Setelah itu Anda bisa mulai menambahkan ide dan menyusun rencana konten.']] as [$question,$answer])<details><summary>{{ $question }}<span>+</span></summary><p>{{ $answer }}</p></details>@endforeach</div></section>
    <section class="cta wrap"><span class="cta-spark" aria-hidden="true">✳</span><div class="eyebrow">IDE ANDA LAYAK JADI NYATA</div><h2>Siap bikin konten<br>lebih terencana?</h2><p>Mulai dari satu workspace. Wujudkan lebih banyak ide.</p><a class="button light" href="{{ route(auth()->check() ? 'dashboard' : 'register') }}">Mulai bersama KontenPro <span>↗</span></a></section>
</main>
<footer class="wrap"><a class="logo" href="{{ url('/') }}">konten<span>pro.</span></a><span>Konten terencana, bisnis berkembang.</span><small>© {{ date('Y') }} KontenPro.</small></footer>
</body>
</html>

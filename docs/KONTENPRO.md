# KONTENPRO — OtakPlenger

## Audit dan keputusan

Target adalah `/var/www/OtakPlenger`, bukan JuraganMigran atau sppg. Kerangka awal: Laravel 13.30.1, PHP 8.3, SQLite (`database/database.sqlite`), Blade, Tailwind 4 dan Vite 8. Model User, password broker, notifikasi, session, cache dan tabel jobs bawaan dipakai kembali. Belum ada UI autentikasi atau modul bisnis sebelum pekerjaan ini. Laravel Boost dipasang sesuai AGENTS.md; installer berhasil memasang MCP/skills tetapi melaporkan template panduan yang tidak kompatibel. Tidak ada penggantian framework, model autentikasi, atau database.

## Skema dan implementasi

Migration `2026_09_05_100000_create_kontenpro_tables.php` hanya menambahkan tabel:

- `workspaces`, `workspace_user`: keanggotaan dengan peran admin/manager/staff.
- `branches`, `branch_user`: cabang dan akses anggota. Admin melihat seluruh cabang; manager/staff hanya cabang yang ditetapkan.
- `posts`, `ideas`, `idea_votes`: jadwal, ide, vote unik, tautan hasil konversi ide.
- `boosters`, `lives`: pencatatan kampanye dan sesi live, uang decimal(18,2).
- `metric_snapshots`: pengamatan kumulatif per posting dengan sumber manual/API.
- `social_connections`: akun platform per cabang, token terenkripsi dengan APP_KEY.

Urutan: autentikasi/workspace → policy dan CRUD → kalender/ide → snapshot dan analitik → AI/integrasi → XLSX → pengujian dan build. Soft delete mempertahankan riwayat modul; foreign key melindungi referensi. Kode cabang yang diarsipkan tidak dipakai ulang. Tidak ada data dummy/seeder otomatis.

## Menjalankan

Gunakan PHP >=8.3 dan Node >=22.12 (Vite 8). Dari root proyek:

```sh
composer install
npm ci
npm run build
php artisan migrate
php artisan serve
```

Jangan gunakan `migrate:fresh`, `migrate:refresh`, atau `db:wipe` pada data nyata. Pastikan user proses PHP dapat menulis `storage`, `bootstrap/cache`, database SQLite dan direktori database (SQLite perlu journal/WAL). Web root harus `public`.

Buka `/register`, buat akun dan workspace. Buat cabang, lalu jadwal/ide. Anggota lain mendaftar dengan email sendiri; admin menambahkan email terdaftar melalui **Anggota & Akses**, memilih peran dan cabang. Pilihan workspace tersedia di navigasi. Manager yang membuat cabang otomatis mendapat akses ke cabang baru. Akses cabang terarsip tetap berlaku untuk riwayat konten.

Auth memakai Laravel session guard `web`, hashing bawaan, regenerasi session saat login, invalidasi saat logout, password broker dan rate limit. Reset memerlukan MAIL_MAILER/MAIL_HOST/MAIL_PORT/MAIL_USERNAME/MAIL_PASSWORD/MAIL_FROM_ADDRESS yang valid. `MAIL_MAILER=log` hanya untuk development; tautan tidak akan dikirim ke kotak masuk.

## AI

```dotenv
GEMINI_API_KEY=
GEMINI_MODEL=
```

Isi model yang tersedia dan mendukung `generateContent` serta structured JSON output pada akun Gemini Anda. Kunci dikirim melalui header server, bukan browser. Permintaan dibatasi 10/menit/pengguna/IP oleh middleware Laravel, timeout 45 detik dan respons divalidasi. UI menjelaskan konfigurasi yang belum lengkap. Hasil dapat diedit, disalin, dibuat ulang, dan disimpan ke draft. Tidak ada caption palsu ketika API gagal.

Dokumentasi resmi: https://ai.google.dev/gemini-api/docs/structured-output dan https://ai.google.dev/api/generate-content.

## TikTok melalui Apify (default)

Isi konfigurasi server:

```dotenv
TIKTOK_METRICS_PROVIDER=apify
APIFY_API_TOKEN=isi_token_dari_Apify_Console
```

Token disimpan hanya di server dan dikirim melalui header Authorization. Ambil token dari Apify Console → Settings → Integrations; jangan bagikan token di chat atau commit `.env`.

Setelah konfigurasi berubah, jalankan `php artisan config:clear`, lalu restart queue worker aplikasi. Worker: `php artisan queue:work --queue=default --timeout=120 --tries=5`. `DB_QUEUE_RETRY_AFTER=180` harus melebihi timeout worker.

Di Jadwal Posting pilih TikTok, isi URL posting video publik, lalu simpan sebagai admin/manager. Aplikasi memakai Actor `clockworks/tiktok-scraper` dengan input `postURLs` satu video, tanpa video terkait atau unduhan media. Link pendek TikTok juga didukung jika redirect dapat dibaca. Tidak memerlukan Login Kit, OAuth, atau akun TikTok terhubung.

Hasil disimpan sebagai snapshot `apify:tiktok`: `playCount` → views, `diggCount` → likes, `commentCount` → jumlah komentar, `shareCount` → share, `collectCount` → save. Isi teks komentar tidak diambil. Klik dan field yang tidak tersedia tetap null, bukan nol. Engagement = likes + komentar + share + save; ER = engagement/views × 100%, hanya jika komponen tersedia.

Pengambilan otomatis hanya saat link baru/ID video, platform, atau cabang berubah. Edit judul tidak memulai run baru. Gunakan **Ambil data terbaru** atau **Sinkronkan semua** untuk pembaruan. Scheduler memeriksa TikTok setiap menit dan mengambil metrik tiap jam selama 24 jam sejak `createTime`/`createTimeISO` dari Apify, bukan tanggal input atau jadwal posting. Waktu upload disimpan pada `tiktok_uploaded_at`. Link lama dibaca sekali untuk mendapatkan waktu upload; jika timestamp tidak tersedia, scraping otomatis berhenti sampai pengguna mencoba manual. Pekerjaan otomatis memeriksa batas 24 jam lagi saat dieksekusi. Setelah periode berakhir, tombol manual tetap tersedia. Setiap run memakai kredit Apify.

Run dibatasi 90 detik; timeout HTTP 100 detik. Kegagalan respons tidak otomatis memulai ulang run berbayar. Jika timeout, periksa Runs di Apify sebelum mencoba lagi. Hasil video lain atau metrik tidak valid ditolak; snapshot sebelumnya dipertahankan. Token belum diisi, kuota habis, atau video tidak tersedia ditampilkan di detail posting. Status token tersedia bukan verifikasi token valid; verifikasi nyata memerlukan run berhasil.

Referensi: [input Actor](https://apify.com/clockworks/tiktok-scraper/input-schema), [endpoint run dan dataset](https://docs.apify.com/api/v2/actor-run-sync-get-dataset-items-post).

## TikTok resmi (opsional) dan Instagram / Meta

Bagian TikTok OAuth berikut hanya berlaku jika `TIKTOK_METRICS_PROVIDER=official`. Instagram tetap memakai koneksi resmi.


```dotenv
APP_URL=https://domain-aplikasi-anda
TIKTOK_CLIENT_KEY=
TIKTOK_CLIENT_SECRET=
TIKTOK_REDIRECT_URI=https://domain-aplikasi-anda/tiktok/callback
INSTAGRAM_CLIENT_ID=
INSTAGRAM_CLIENT_SECRET=
INSTAGRAM_GRAPH_VERSION=
```

`INSTAGRAM_GRAPH_VERSION` wajib diisi versi Graph yang didukung aplikasi Anda (format `vNN.N`), sehingga versi tidak dibekukan ke endpoint lama. Daftarkan redirect URI persis:

- TikTok: nilai `TIKTOK_REDIRECT_URI`, misalnya `https://domain-aplikasi-anda/tiktok/callback`. Daftarkan nilai yang sama persis pada Login Kit → Web → Redirect URI di TikTok Developer Portal. URL ini dipakai untuk otorisasi dan penukaran token. Jika variabel kosong, aplikasi memakai `/social/tiktok/callback`.
- `https://domain-aplikasi-anda/social/instagram/callback`

Pada Jadwal Posting, pilih TikTok lalu isi **URL posting** dengan link `https://www.tiktok.com/@username/video/ID`, `vm.tiktok.com`, `vt.tiktok.com`, atau `www.tiktok.com/t/...`. ID video diekstrak otomatis. Link pendek dibaca dengan batas waktu dan setiap tujuan redirect dibatasi ke host TikTok. Link profil atau link yang tidak dapat dibaca ditolak dengan pesan validasi.

Saat admin/manager menyimpan link, sinkronisasi dimasukkan ke antrean dan halaman detail menampilkan kartu views, likes, jumlah komentar, share, save, klik, engagement dan ER. Muat ulang halaman setelah worker selesai. Staff dapat menyimpan link tetapi sinkronisasi tetap dilakukan admin/manager. Hubungkan akun pemilik video di menu Koneksi untuk cabang yang sama; link video akun lain tidak dapat diambil oleh Display API. Kegagalan API tidak membatalkan penyimpanan posting.

TikTok menggunakan Login Kit v2 dan Display API, scopes `user.info.basic,video.list`. Endpoint query memverifikasi video milik pengguna. Views, likes, komentar dan share tersedia; save/klik tidak tersedia dalam respons Display API dan disimpan null.

Instagram memakai **Instagram API with Instagram Login** untuk akun Professional (Business/Creator), bagian dari Meta. Scopes `instagram_business_basic,instagram_business_manage_insights`. Gunakan App Review/akses yang sesuai. Ini bukan integrasi Facebook Page atau Instagram consumer. Akun yang disetujui, kemampuan metrik per media dan versi Graph perlu diverifikasi memakai kredensial sungguhan. Code exchange → long-lived token, refresh sebelum kedaluwarsa, validasi pemilik media dan insight endpoint sudah diimplementasikan. ID eksternal posting harus ID media dari akun cabang yang terhubung.

State OAuth acak sekali pakai, berumur 10 menit dan terikat session/pengguna/workspace/cabang. Maksimal 10 percobaan tersimpan per platform sehingga klik Hubungkan lagi tidak langsung membatalkan percobaan sebelumnya. Callback yang tidak cocok tidak menghapus state lain. Mulai otorisasi pada domain callback, di browser yang sama; jika sesi hilang atau kedaluwarsa, halaman integrasi meminta pengguna memulai ulang. Admin/manager berizin yang boleh menghubungkan, mencabut dan melakukan sinkronisasi. Token menggunakan encrypted casts, disembunyikan dalam serialisasi, error yang tersimpan disanitasi. Jangan mengaktifkan pencatatan HTTP mentah yang dapat merekam URL pertukaran token Instagram; jangan mengubah APP_KEY tanpa migrasi ulang token terenkripsi.

Dokumentasi yang diperiksa:

- https://developers.tiktok.com/doc/login-kit-web/
- https://developers.tiktok.com/docs/en/oauth-user-access-token-management
- https://developers.tiktok.com/doc/tiktok-api-v2-video-query/
- https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api (koleksi resmi Meta)
- https://www.postman.com/meta/instagram/folder/23987686-f659d7d1-d74c-44e4-9192-9b1e8694c511 (insights resmi Meta)

Halaman developers.facebook.com tidak dapat diambil melalui alat browsing saat implementasi; referensi resmi Meta di Postman digunakan. Pengujian HTTP palsu menguji kontrak dan kegagalan; koneksi nyata memerlukan kredensial serta approval dan belum diklaim berhasil.

## Queue dan Scheduler

```dotenv
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=180
```

```sh
php artisan queue:work --queue=default --timeout=120 --tries=5
php artisan schedule:list
```

Jalankan worker melalui supervisor/service di production. Cron setiap menit:

```cron
* * * * * cd /var/www/OtakPlenger && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler memasukkan posting ber-ID eksternal TikTok/Instagram setiap jam. Tombol per-post dan massal memakai job yang sama. Job memakai lock per posting dan koneksi, batas 30 permintaan sinkronisasi/menit/koneksi, retry 5 kali dengan backoff 60/180/600/1800 detik. `retry_after` harus melebihi timeout worker. Queue harus berjalan agar antrean diproses. `php artisan queue:failed` untuk inspeksi kegagalan; data terakhir dipertahankan, kesalahan terlihat di posting dan koneksi.

## Makna data dan laporan

- UTC disimpan di database; input/output tanggal dikonversi Asia/Jakarta. Tidak ada perubahan zona waktu global yang memengaruhi tabel awal.
- Posting/performa difilter berdasarkan `scheduled_at`; booster/live berdasarkan `starts_at`; cabang/ide berdasarkan `created_at`. Batas hari WIB dikonversi ke UTC. Draft tanpa jadwal tidak termasuk filter jadwal.
- Peringkat berdasarkan views snapshot terbaru. Total tidak menjumlahkan beberapa snapshot kumulatif untuk satu konten. Grafik menampilkan urutan pengamatan kumulatif per konten dan sumber, lengkap dengan tabel waktu; maksimal 300 pengamatan terakhir.
- Perbandingan memisahkan sumber manual/API. ER tertimbang hanya menggunakan konten yang memiliki views dan komponen engagement sesuai sumber. Cakupan konten berdata ditampilkan. Null berbeda dari nol.
- Total engagement = likes + komentar + share + save. ER = engagement / views × 100. Khusus sumber `api:tiktok`, engagement = likes + komentar + share karena save tidak disediakan; nilai save tetap null. Jika salah satu komponen yang diperlukan tidak tersedia, engagement/ER tidak tersedia.
- CPC, CPV dan biaya per engagement memakai pengeluaran aktual. Pertumbuhan = (engagement − baseline) / baseline × 100. ROAS = pendapatan teratribusi / pengeluaran aktual; nol/null pada pembagi menghasilkan tidak tersedia.
- XLSX memakai PhpSpreadsheet 5.9, tujuh sheet opsional, kolom Indonesia, format uang/tanggal/persentase, autofilter/freeze header. Teks ditulis sebagai string eksplisit agar tidak menjadi formula Excel.
- Ekspor bersifat sinkron dan memuat workbook di memori; untuk dataset besar, tambahkan job ekspor dan penyimpanan sementara sesuai kapasitas server.
- Kanban memakai halaman aktif (20 ide); pindah tahap melalui kontrol kartu. Filter dan pagination tersedia.
- Kalender dan jadwal adalah perencanaan publikasi. Tidak ada auto-publish, pembelian iklan otomatis, atau siaran video.
- Aset privat maksimal 20 MB: JPEG/PNG/WebP/PDF/MP4/MOV. Unduhan memerlukan policy; tidak perlu `storage:link` untuk aset ini.

## Verifikasi

```sh
php artisan test
vendor/bin/pint --test
npm run build
```

Suite menggunakan SQLite `:memory:` dan HTTP fake; tidak menghapus database proyek. Meliputi autentikasi/reset, isolasi workspace/cabang, policy staff, CRUD, WIB, arsip riwayat, vote unik, konversi idempoten, file privat, null/nol/metrik biaya, pemilihan snapshot, workbook XLSX/formula injection, Gemini, state OAuth, enkripsi token dan kegagalan/sukses sinkronisasi TikTok. Hasil akhir pengujian/build dicatat dalam ringkasan penyerahan.

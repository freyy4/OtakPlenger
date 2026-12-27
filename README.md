# OtakPlenger

Aplikasi perencanaan konten dan pemantauan performa media sosial untuk tim dengan beberapa workspace dan cabang. Folder server dan repository GitHub bernama OtakPlenger.

<!-- APP-VERSION:START -->
**Versi pencatatan:** `v0.1.5`  
**Terakhir diperbarui:** 2026-12-28 01:40:04 WIB
<!-- APP-VERSION:END -->

## Fitur utama

- Workspace, cabang, anggota, dan pembatasan akses admin/manager/staff.
- Jadwal posting, kalender konten, ide, voting, dan konversi ide menjadi draft.
- Pencatatan booster/kampanye dan sesi live.
- Snapshot metrik serta analitik performa TikTok/Instagram, dengan integrasi yang memerlukan konfigurasi dan akses API.
- Pembuatan caption melalui Gemini, impor konten, dan ekspor XLSX.

Kalender digunakan untuk perencanaan publikasi; aplikasi belum menyediakan auto-publish. Pengambilan metrik dan pembuatan caption memerlukan kredensial provider serta worker yang berjalan. Lihat [panduan lengkap KONTENPRO](docs/KONTENPRO.md).

## Teknologi dan menjalankan lokal

PHP 8.3+, Laravel v13.30.1, Blade, dan Vite. Gunakan versi Node yang sesuai `package.json` dan paket Vite yang terkunci pada proyek.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
# Atur koneksi database dan layanan yang dibutuhkan di .env terlebih dahulu.
php artisan migrate
npm run build
php artisan serve
```

Langkah di atas untuk instalasi lokal baru. Jangan menimpa `.env` server yang sudah berjalan. Konfigurasi database, integrasi, dan kredensial berada di `.env` dan tidak diunggah ke GitHub. Worker antrean dan scheduler perlu dijalankan terpisah untuk fitur yang menggunakannya.

## Versi dan riwayat update

`v0.1.0` adalah awal pencatatan versi pada README, bukan klaim versi rilis historis atau kesiapan produksi. Setiap commit melalui auto-sync server berikutnya menaikkan patch (`v0.1.1`, `v0.1.2`, dst.) dan menambahkan catatan bertanggal WIB. Ini versi snapshot sinkronisasi; tidak membuat tag atau GitHub Release.

Ringkasan otomatis dibentuk dari file dan jenis perubahan. Ringkasan menjelaskan area yang tersentuh, bukan jaminan fitur selesai atau pengujian lulus. Update manual di luar auto-sync perlu dicatat sendiri. Bagian otomatis dikelola server; catatan tambahan dapat ditulis di luar penandanya.

<!-- AUTO-UPDATES:START -->
| Tanggal (WIB) | Versi | Update |
| --- | --- | --- |
| 2026-12-28 01:40:04 WIB | v0.1.5 | Update tampilan, content schedule, overview dan 1 bagian lainnya (6 file; 6 diubah). <!-- snapshot:4453be4ba5f300b7581aa0ca3e7ebcfce29178c9d15de9e694fb7cb8c66f174e --> |
| 2026-12-27 23:25:04 WIB | v0.1.4 | Update content schedule, pengujian, tampilan (3 file; 3 diubah). <!-- snapshot:b5641b3eeb027b45c01ba705d285840fdcad41cf4a66cbd10ae2e38685ffe2df --> |
| 2026-12-27 20:30:04 WIB | v0.1.3 | Update tampilan, content schedule, google calendar connection dan 9 bagian lainnya (19 file; 10 ditambah, 9 diubah). <!-- snapshot:fdac981362343376f62ce1b870921c7fe57c1d657cf18e4da3787f5134771834 --> |
| 2026-10-20 19:49:43 WIB | v0.1.2 | Update dokumentasi (1 file; 1 diubah). <!-- snapshot:b6a3b45c4d8dc9bb0aff4f83da630a5ab920bf61580fdc1bd2f6b7af7c061e25 --> |
| 2026-10-20 19:49:24 WIB | v0.1.1 | Update dokumentasi, konfigurasi, tampilan dan 48 bagian lainnya (165 file; 164 ditambah, 1 diubah). <!-- snapshot:9d6e1864f01002d53eb748de11e67edaeed3819f8f0815e7554ef9480f9368e2 --> |
| 20 Oktober 2026 | v0.1.0 | Mulai pencatatan versi; README menjelaskan aplikasi, fitur, cara menjalankan, dan riwayat perubahan. |
<!-- AUTO-UPDATES:END -->

### Riwayat sebelum pencatatan versi

| Tanggal (WIB) | Versi | Perubahan yang tercatat |
| --- | --- | --- |
| 5 September 2026 | Belum diberi versi | Snapshot aplikasi lama pada repository GitHub (`9b5bba0`, first commit). |

Riwayat repository lama dipertahankan melalui merge. Kode server menjadi snapshot terbaru; tanggal commit awal bukan tanggal pembuatan semua fitur.

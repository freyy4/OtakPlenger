@extends('kontenpro.layout')
@section('title', 'Impor Excel Konten')
@section('content')
<div class="page-heading"><div><h1>Impor Excel Konten</h1><p class="muted">Masukkan data konten dan performa dari Excel ke Jadwal Posting.</p></div><a class="button" href="{{ route('content-import.template') }}">Unduh template</a></div>
@if(session('import_report'))
@php($report = session('import_report'))
<section class="panel" role="status"><h2>Hasil impor</h2><p>{{ $report['branches_created'] ?? 0 }} cabang baru · {{ $report['imported'] }} berhasil · {{ $report['skipped'] }} dilewati (duplikat/di luar cabang pilihan) · {{ $report['failed'] }} gagal</p>
@if($report['errors'])<div class="table-wrap"><table><thead><tr><th>Baris Excel</th><th>Keterangan</th></tr></thead><tbody>@foreach($report['errors'] as $error)<tr><td>{{ $error['row'] }}</td><td>{{ $error['message'] }}</td></tr>@endforeach</tbody></table></div><p class="footnote">Menampilkan maksimal 50 kesalahan. Perbaiki baris yang gagal sebelum mengunggah ulang.</p>@endif
<a href="{{ route('records.index', 'posts') }}">Lihat Jadwal Posting →</a></section>
@endif
<form class="panel" method="post" enctype="multipart/form-data" action="{{ route('content-import.store') }}">@csrf
<div class="form-grid"><label>Cabang tujuan<select name="branch_id" required><option value="all" @selected(old('branch_id', 'all') === 'all')>Semua cabang (sesuai akun di Excel)</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>@endforeach</select></label><label>File Excel<input type="file" name="file" accept=".xlsx,.xls" required></label><label>Nama sheet (opsional)<input name="sheet" value="{{ old('sheet') }}" placeholder="Otomatis: Konten Terupload"></label></div>
<p class="muted">Format CBM: pilih sheet Konten Terupload, Stok, Monthly Meeting 14 okt, atau laporan Booster. Akun/Akun Tiktok dicocokkan ke nama atau kode cabang yang Anda boleh akses. Pilih Semua cabang untuk mengikuti akun pada setiap baris dan membuat cabang baru otomatis (khusus admin/manager), atau pilih satu cabang untuk mengimpor hanya akun cabang tersebut. Template standar membutuhkan pilihan satu cabang. Kolom booster dan bahan mentah disimpan sebagai catatan pada caption; transaksi booster tidak dibuat otomatis.</p>
<p class="muted">Angka rb/jt dan editor huruf besar/kecil dibaca otomatis. Metrik sebelum dan sesudah booster disimpan terpisah bila tersedia. Data CBM tanpa URL dicocokkan lewat judul, cabang, platform dan jadwal untuk mencegah impor berulang.</p>
<p class="muted">Maksimal 5 MB dan 500 baris template standar; format CBM maksimal 2000 baris sheet. Baris pertama berisi header; title (Judul) dan platform wajib. Platform: TikTok, Instagram, YouTube, Facebook.</p>
<p class="muted">Kolom kosong memakai pilar Edukasi/Tips, format Reels/Shorts, dan status draft. Jadwal: YYYY-MM-DD HH:MM dalam WIB atau tanggal Excel. Status scheduled, posted, delayed wajib memiliki jadwal.</p>
<p class="muted">Metrik opsional: views, likes, comments, shares, saves, clicks. URL posting yang sudah ada di workspace dilewati. Konten tanpa URL akan dibuat sebagai data baru setiap kali diimpor. Impor tidak mengambil data dari internet.</p>
<button class="button" type="submit">Impor data konten</button></form>
@endsection

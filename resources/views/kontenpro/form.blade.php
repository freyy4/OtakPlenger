@extends('kontenpro.layout')
@section('title',($item->exists?'Edit ':'Tambah ').$def['label'])
@section('content')
<div class="page-heading"><div><span class="eyebrow">{{ $def['label'] }}</span><h1>{{ $item->exists?'Rapikan detail Anda':'Mulai sesuatu yang baru' }}</h1><p class="muted">Kolom bertanda * wajib diisi. Semua jadwal menggunakan WIB.</p></div><a href="{{ route('records.index',$module) }}">← Kembali</a></div>
@if($module!=='branches' && $branches->isEmpty())<div class="notice">Belum ada cabang yang dapat diakses. Minta admin menetapkan akses atau buat cabang terlebih dahulu.</div>@endif
<form method="post" enctype="multipart/form-data" action="{{ $item->exists?route('records.update',[$module,$item->id]):route('records.store',$module) }}" class="panel">@csrf @if($item->exists)@method('put')@endif<div class="form-grid">
@foreach($def['fields'] as $name=>$field)
@php($value=old($name, $field['type']==='datetime-local' ? $item->$name?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : $item->$name))
@if($name==='scheduled_at' && !$value && request('date'))@php($value=request('date').'T09:00')@endif
<label class="{{ $field['type']==='textarea'?'wide':'' }}">{{ $field['label'] }} {{ $field['required']?'*':'' }}
@if(in_array($field['type'],['select','branch','post']))<select name="{{ $name }}" @required($field['required'])><option value="">Pilih {{ strtolower($field['label']) }}</option>@if(in_array($field['type'],['branch','post']))@foreach($field['type']==='branch'?$branches:$posts as $option)<option value="{{ $option->id }}" @selected((string)$value===(string)$option->id)>{{ $option->name??$option->title }}{{ $option->trashed()?' (arsip)':'' }}</option>@endforeach @else @foreach($field['options'] as $option)<option @selected($value===$option)>{{ $option }}</option>@endforeach @endif</select>
@elseif($field['type']==='textarea')<textarea name="{{ $name }}" rows="4" maxlength="20000" @required($field['required'])>{{ $value }}</textarea>
@else<input type="{{ $field['type']==='money'?'number':$field['type'] }}" name="{{ $name }}" value="{{ $value }}" @required($field['required']) @if(in_array($field['type'],['money','number'])) min="0" step="{{ $field['type']==='money'?'0.01':'1' }}" @endif>
@endif @if($module==='posts' && $name==='published_url')<small>Untuk TikTok, tempel link video lengkap atau link pendek. {{ config('services.tiktok.provider')==='apify'?'Link baru yang disimpan admin/manager diambil melalui Apify menggunakan kredit akun.':'Saat disimpan oleh admin/manager, performa diambil dari akun pemilik video yang terhubung.' }}</small>@endif @error($name)<small class="danger">{{ $message }}</small>@enderror</label>
@endforeach
</div><div class="form-footer"><a href="{{ route('records.index',$module) }}">Batal</a><button class="button">Simpan {{ strtolower($def['label']) }}</button></div></form>
@if($module==='posts' && $item->exists)
@php($snapshot=$item->latestSnapshot)
@php($performance=\App\Services\Metrics::content($snapshot))
<section class="panel"><h2>Performa konten</h2>
@if($item->platform==='TikTok' && config('services.tiktok.provider')==='apify')
@if($item->tiktok_uploaded_at)
<p class="muted">Upload TikTok: {{ $item->tiktok_uploaded_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB. Pembaruan otomatis tiap jam sampai {{ $item->tiktok_uploaded_at->copy()->addDay()->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB. {{ $item->tiktok_uploaded_at->copy()->addDay()->isPast()?'Periode 24 jam sudah selesai.':'Periode pemantauan aktif.' }}</p>
@else
<p class="muted">Waktu upload TikTok belum tersedia. Waktu upload akan dibaca dari hasil scraping untuk menentukan periode pembaruan otomatis 24 jam.</p>
@endif
@endif
@if($snapshot)
<p class="muted">Sumber: {{ $snapshot->source }} · Pengamatan {{ $snapshot->recorded_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
<div class="stats compact">
@foreach(['views'=>'Views','likes'=>'Likes','comments'=>'Komentar','shares'=>'Share','saves'=>'Save','clicks'=>'Klik'] as $key=>$label)
<div class="stat"><span>{{ $label }}</span><strong>{{ $snapshot->$key===null?'—':number_format($snapshot->$key,0,',','.') }}</strong>@if($snapshot->$key===null)<small>Belum tersedia</small>@endif</div>
@endforeach
@foreach(['engagement'=>'Total engagement','engagement_rate'=>'Engagement rate (%)'] as $key=>$label)
<div class="stat"><span>{{ $label }}</span><strong>{{ $performance[$key]===null?'—':number_format($performance[$key],$key==='engagement'?0:2,',','.') }}</strong>@if($performance[$key]===null)<small>Belum tersedia</small>@endif</div>
@endforeach
</div>
<p class="footnote">{{ $snapshot->source==='api:tiktok'?'Engagement TikTok = likes + komentar + share. Save dan klik tidak disediakan API TikTok.':'Engagement = likes + komentar + share + save.' }} ER = engagement / views × 100%.</p>
@else
<p class="muted">Belum ada data performa. Simpan link video TikTok lalu muat ulang halaman setelah sinkronisasi selesai.</p>
@endif
@if($item->platform==='TikTok')<p class="footnote">{{ config('services.tiktok.provider')==='apify'?'Gunakan link video publik. Data diambil melalui Apify tanpa otorisasi akun TikTok.':'Video harus milik akun TikTok yang dihubungkan untuk cabang ini.' }} <a href="{{ route('social.index') }}">Kelola koneksi akun →</a></p>@endif
</section>
@endif
@if($module==='posts' && $item->exists)<section class="panel"><h2>Snapshot performa manual</h2><p class="muted">Masukkan nilai kumulatif saat pengamatan. Kosong berarti belum tersedia; nol berarti hasil aktual nol.</p><form method="post" action="{{ route('posts.snapshots',$item) }}">@csrf<div class="form-grid"><label>Waktu pengamatan (WIB)<input type="datetime-local" name="recorded_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required></label>@foreach(['views'=>'Views','likes'=>'Likes','comments'=>'Komentar','shares'=>'Share','saves'=>'Save','clicks'=>'Klik'] as $key=>$label)<label>{{ $label }}<input type="number" min="0" name="{{ $key }}"></label>@endforeach</div><button class="button secondary">Simpan snapshot</button></form><p class="footnote">Sinkronisasi terakhir: {{ $item->synced_at?->timezone('Asia/Jakarta')->format('d M Y H:i')??'Belum pernah' }}</p>@if($item->sync_error)<div class="notice error">{{ $item->sync_error }}</div>@endif @if(in_array(app(\App\Services\WorkspaceContext::class)->role(),['admin','manager']))<form method="post" action="{{ route('social.sync',$item) }}">@csrf<button class="text-button">Ambil data terbaru →</button></form>@endif</section>@endif
@if($module==='boosters' && $item->exists)<section class="panel"><h2>Hasil kampanye</h2><div class="stats compact">@foreach(\App\Services\Metrics::booster($item) as $metric=>$value)<div class="stat"><span>{{ ['engagement'=>'Total engagement','engagement_rate'=>'ER (%)','cpc'=>'CPC (Rp)','cpv'=>'CPV (Rp)','cost_per_engagement'=>'Biaya/engagement (Rp)','engagement_growth'=>'Pertumbuhan engagement (%)','roas'=>'ROAS (×)'][$metric] }}</span><strong>{{ $value===null?'—':number_format($value,2,',','.') }}</strong>@if($value===null)<small>Belum tersedia</small>@endif</div>@endforeach</div></section>@endif
@if($module==='lives' && $item->exists)<section class="panel"><h2>Target dan realisasi</h2>@foreach(['GMV'=>[$item->actual_gmv,$item->target_gmv],'Penonton'=>[$item->peak_viewers,$item->target_viewers]] as $label=>[$actual,$target])<p>{{ $label }}: {{ $actual??'Belum tersedia' }} / {{ $target??'Belum tersedia' }} · Pencapaian {{ \App\Services\Metrics::ratio($actual,$target,100)??'Belum tersedia' }} %</p>@endforeach</section>@endif
@endsection

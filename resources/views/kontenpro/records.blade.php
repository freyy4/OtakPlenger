@extends('kontenpro.layout')
@section('title',$def['label'])
@section('content')
<div class="page-heading"><div><span class="eyebrow">RUANG KERJA KONTEN</span><h1>{{ $def['label'] }}</h1><p class="muted">{{ $records->total() }} data · Kelola seluruh aktivitas cabang Anda.</p></div>@can('create',\App\Services\ModuleRegistry::model($module))<a class="button" href="{{ route('records.create',$module) }}">+ Tambah {{ strtolower($def['label']) }}</a>@endcan</div>
@if($module==='posts') @can('create',\App\Models\Post::class)<p><a class="button" href="{{ route('content-import.index') }}">↑ Impor Excel</a></p>@endcan @endif
@if(in_array($module,['boosters','lives']))<div class="tabs"><a class="{{ $module==='boosters'?'selected':'' }}" href="{{ route('records.index','boosters') }}">Kampanye booster</a><a class="{{ $module==='lives'?'selected':'' }}" href="{{ route('records.index','lives') }}">Sesi live</a></div><p class="footnote">Pencatatan jadwal, anggaran, dan hasil. Transaksi iklan dan siaran dilakukan di platform masing-masing.</p>@endif
@include('kontenpro.filters')
<p class="footnote">Basis filter tanggal: {{ $def['date']==='created_at'?'tanggal pembuatan':'tanggal jadwal mulai' }} dalam WIB.</p>
@if($module==='ideas')<div class="tabs"><a href="{{ request()->fullUrlWithQuery(['view'=>'list']) }}">Daftar</a><a href="{{ request()->fullUrlWithQuery(['view'=>'kanban']) }}">Kanban</a></div>@endif
@if($module==='ideas' && request('view')==='kanban')
<p class="muted">Papan menampilkan halaman aktif (maksimal {{ $records->perPage() }} ide). Gunakan pilihan tahap pada kartu untuk memindahkan ide.</p><div class="kanban">@foreach($def['fields']['status']['options'] as $stage)<section class="kanban-column"><h3>{{ ucfirst($stage) }} <span class="badge">{{ $records->where('status',$stage)->count() }}</span></h3>@forelse($records->where('status',$stage) as $item)<article class="idea-card"><span class="badge">{{ $item->platform }}</span><h3><a href="{{ route('records.edit',[$module,$item->id]) }}">{{ $item->title }}</a></h3><p>{{ Str::limit($item->hook,120) }}</p>@include('kontenpro.idea-actions')</article>@empty<p class="muted">Belum ada ide pada tahap ini.</p>@endforelse</section>@endforeach</div>
@else
<div class="panel table-wrap"><table><thead><tr><th>{{ $module==='branches'?'Cabang':'Judul' }}</th>@if($module!=='branches')<th>Cabang / Platform</th>@else<th>Kota / PIC</th>@endif<th>Status</th><th>{{ $def['date']==='created_at'?'Dibuat':'Jadwal mulai' }}</th><th>Aksi</th></tr></thead><tbody>
@forelse($records as $item)<tr><td><strong>{{ $item->title??$item->name }}</strong><small>{{ $item->pillar??$item->code }}</small></td><td>@if($module!=='branches'){{ $item->branch?->name }}<small>{{ $item->platform }}</small>@else{{ $item->city }}<small>{{ $item->contact_name }}</small>@endif</td><td><span class="badge {{ $item->status }}">{{ $item->status }}</span></td><td>{{ $item->{$def['date']}?->timezone('Asia/Jakarta')->format('d M Y, H:i')??'Belum dijadwalkan' }}</td><td><div class="actions">@can('update',$item)<a href="{{ route('records.edit',[$module,$item->id]) }}">Edit</a>@endcan
@if($module==='posts')<form method="post" action="{{ route('posts.duplicate',$item) }}">@csrf<button class="text-button">Duplikat</button></form>@endif
@can('delete',$item)<form method="post" action="{{ route('records.destroy',[$module,$item->id]) }}" data-confirm="Arsipkan data ini? Riwayat tetap disimpan.">@csrf @method('delete')<button class="text-button danger">Arsipkan</button></form>@endcan</div>
@if($module==='ideas')@include('kontenpro.idea-actions')@endif</td></tr>@empty<tr><td colspan="5"><div class="empty"><span>▤</span><h3>Belum ada data</h3><p>Tambahkan data pertama atau sesuaikan filter Anda.</p></div></td></tr>@endforelse
</tbody></table></div>
@endif
<p class="footnote">Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ $records->total() }} data.</p>
<div class="pagination">{{ $records->links() }}</div>
@endsection

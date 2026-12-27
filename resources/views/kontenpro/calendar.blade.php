@extends('kontenpro.layout')
@section('title','Penjadwalan Konten')
@section('content')
<div class="page-heading"><div><span class="eyebrow">JADWAL KONTEN TERHUBUNG</span><h1>Penjadwalan Konten</h1><p class="muted">Buat dan kelola jadwal langsung di OtakPlenger. Sinkronkan satu arah ke Google Calendar bila terhubung.</p></div></div>

<section class="panel scheduling-panel" aria-labelledby="schedule-panel-title">
    <div class="section-heading schedule-panel-heading">
        <div><h2 id="schedule-panel-title">Jadwal berulang</h2><p class="muted">Input jadwal tetap bisa dibuat di OtakPlenger. Google Calendar menjadi sinkronisasi opsional untuk workspace.</p></div>
        <div class="calendar-connection-status">
            @if($googleCalendarConnected && $googleCalendarConfigured)
                <span class="badge active">Google Calendar terhubung</span>
            @elseif($googleCalendarConnected)
                <span class="badge review">Koneksi tersimpan, OAuth server belum siap</span>
            @elseif($canManageSchedules && $googleCalendarConfigured)
                <form method="post" action="{{ route('calendar.google.connect') }}">@csrf<button class="button" type="submit">Hubungkan Google Calendar</button></form>
            @elseif($canManageSchedules)
                <span class="badge review">OAuth Google Calendar belum dikonfigurasi</span>
            @else
                <span class="badge">Belum terhubung</span>
            @endif
        </div>
    </div>

    @if($canManageSchedules)
        @php($branchValue = old('branch_id', $editingSchedule?->branch_id))
        @php($editorValue = old('editor_id', $editingSchedule?->editor_id))
        @php($parityValue = old('parity', $editingSchedule?->parity ?? ''))
        <form class="schedule-form" method="post" action="{{ $editingSchedule ? route('calendar.schedules.update', $editingSchedule) : route('calendar.schedules.store') }}">
            @csrf
            @if($editingSchedule) @method('put') @endif
            <div class="form-grid schedule-fields">
                <label for="schedule-parity">Tanggal genap/ganjil
                    <select id="schedule-parity" name="parity" required>
                        <option value="">Pilih pola tanggal</option>
                        <option value="even" @selected($parityValue === 'even')>Tanggal genap</option>
                        <option value="odd" @selected($parityValue === 'odd')>Tanggal ganjil</option>
                    </select>
                </label>
                <label for="schedule-editor">Editor
                    <select id="schedule-editor" name="editor_id" data-schedule-editor data-editor-scope="{{ $isWorkspaceAdmin ? 'workspace' : 'branch' }}" required>
                        <option value="">Pilih editor</option>
                        @if($isWorkspaceAdmin)
                            @foreach($workspaceEditors as $editor)
                                <option value="{{ $editor->id }}" data-workspace-editor="true" @selected((string) $editorValue === (string) $editor->id)>{{ $editor->name }}</option>
                            @endforeach
                        @else
                            @foreach($scheduleBranches as $branch)
                                @foreach($branch->users as $editor)
                                    <option value="{{ $editor->id }}" data-branch-id="{{ $branch->id }}" @selected((string) $editorValue === (string) $editor->id)>{{ $editor->name }}</option>
                                @endforeach
                            @endforeach
                        @endif
                    </select>
                    <small>{{ $isWorkspaceAdmin ? 'Admin dapat memilih semua editor staff di workspace.' : 'Hanya editor workspace yang punya akses ke cabang terpilih.' }}</small>
                </label>
                <label for="schedule-starts-on">Tanggal
                    <input id="schedule-starts-on" type="date" name="starts_on" value="{{ old('starts_on', $editingSchedule?->starts_on?->toDateString()) }}" required>
                    <small>Tanggal pertama jadwal; harus cocok dengan pola genap/ganjil.</small>
                </label>
                <label for="schedule-branch">Cabang
                    <select id="schedule-branch" name="branch_id" data-schedule-branch required>
                        <option value="">Pilih cabang</option>
                        @foreach($scheduleBranches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) $branchValue === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <p class="schedule-help">Event dibuat seharian di OtakPlenger dan berulang menurut pola yang dipilih selama satu bulan. Jika Google Calendar terhubung, jadwal akan disinkronkan satu arah.</p>
            <div class="form-footer">
                @if($editingSchedule)<a class="button secondary" href="{{ route('calendar') }}">Batal</a>@endif
                <button class="button" type="submit">{{ $editingSchedule ? 'Simpan perubahan' : 'Buat jadwal' }}</button>
            </div>
        </form>
        @if(! $googleCalendarConfigured)
            <p class="schedule-help" role="status">Google Calendar belum terhubung karena OAuth server belum dikonfigurasi. Jadwal tetap bisa dibuat dan dikelola di OtakPlenger.</p>
        @elseif(! $googleCalendarConnected)
            <p class="schedule-help" role="status">Google Calendar belum terhubung. Jadwal tetap bisa dibuat di OtakPlenger dan disinkronkan nanti.</p>
        @endif
    @else
        <p class="schedule-help" role="status">Hubungi admin workspace untuk mengelola jadwal konten.</p>
    @endif
</section>

<section class="panel schedule-list-panel" aria-labelledby="schedule-list-title">
    <div class="section-heading"><div><h2 id="schedule-list-title">Daftar jadwal</h2><p class="muted">Jadwal yang terlihat mengikuti akses cabang akun lu.</p></div></div>
    @if($schedules->isEmpty())
        <div class="empty schedule-empty"><span aria-hidden="true">▦</span><h3>Belum ada penjadwalan konten</h3><p>Buat jadwal pertama di OtakPlenger; sinkronisasi Google Calendar bisa dihubungkan nanti.</p></div>
    @else
        <div class="schedule-list">
            @foreach($schedules as $schedule)
                <article class="schedule-card">
                    <div class="schedule-card-main">
                        <div class="schedule-card-title"><strong>{{ $schedule->branch?->name ?? 'Cabang dihapus' }} · {{ $schedule->editor_name_snapshot }}</strong><span class="badge {{ $schedule->google_sync_status === 'synced' ? 'active' : ($schedule->google_sync_status === 'failed' ? 'review' : 'scheduled') }}">{{ $schedule->google_sync_status === 'synced' ? 'Tersinkron' : ($schedule->google_sync_status === 'failed' ? 'Sync gagal' : 'Belum tersinkron') }}</span></div>
                        <p>{{ $schedule->parity === 'even' ? 'Tanggal genap' : 'Tanggal ganjil' }} · {{ $schedule->starts_on->translatedFormat('d M Y') }} sampai {{ $schedule->ends_on->translatedFormat('d M Y') }}</p>
                        @if($schedule->google_sync_status === 'failed')<small class="schedule-sync-note">Google Calendar belum tersinkron. Coba sinkronkan ulang.</small>@endif
                    </div>
                    @if($canManageSchedules)
                        <div class="schedule-actions">
                            <a class="button secondary" href="{{ route('calendar', ['edit_schedule' => $schedule->id, 'date' => $date->toDateString(), 'view' => $mode]) }}">Edit</a>
                            @if($schedule->google_sync_status !== 'synced' && $googleCalendarConnected && $googleCalendarConfigured)
                                <form method="post" action="{{ route('calendar.schedules.sync', $schedule) }}" data-confirm="Coba sinkronkan jadwal ini dengan Google Calendar?">@csrf<button class="button secondary" type="submit">Sinkronkan ulang</button></form>
                            @endif
                            <form method="post" action="{{ route('calendar.schedules.destroy', $schedule) }}" data-confirm="{{ $schedule->google_event_id ? 'Hapus jadwal ini dan event Google Calendar yang terhubung?' : 'Hapus jadwal ini dari OtakPlenger?' }}">@csrf @method('delete')<button class="text-button danger" type="submit">Hapus</button></form>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
        @if($schedules->count() === 100)<p class="footnote">Menampilkan 100 jadwal pertama.</p>@endif
    @endif
</section>

<section aria-labelledby="calendar-events-title">
    <div class="page-heading calendar-events-heading"><div><span class="eyebrow">AKTIVITAS HARIAN</span><h2 id="calendar-events-title">Kalender posting dan live</h2><p class="muted">Termasuk jadwal genap/ganjil di rentang kalender ini.</p></div><a class="button secondary" href="{{ route('records.create','posts') }}">+ Jadwalkan posting</a></div>
    @include('kontenpro.filters')
    <div class="panel"><div class="section-heading"><div class="actions"><a class="button secondary" href="{{ request()->fullUrlWithQuery(['date'=>match($mode){'day'=>$date->subDay()->toDateString(),'week'=>$date->subWeek()->toDateString(),default=>$date->subMonthNoOverflow()->toDateString()}]) }}" aria-label="Periode sebelumnya">←</a><h3>{{ $date->translatedFormat('F Y') }}</h3><a class="button secondary" href="{{ request()->fullUrlWithQuery(['date'=>match($mode){'day'=>$date->addDay()->toDateString(),'week'=>$date->addWeek()->toDateString(),default=>$date->addMonthNoOverflow()->toDateString()}]) }}" aria-label="Periode berikutnya">→</a><a href="{{ request()->fullUrlWithQuery(['date'=>now('Asia/Jakarta')->toDateString()]) }}">Hari ini</a></div><div class="tabs">@foreach(['month'=>'Bulanan','week'=>'Mingguan','day'=>'Harian'] as $key=>$label)<a class="{{ $mode===$key?'selected':'' }}" href="{{ request()->fullUrlWithQuery(['view'=>$key]) }}">{{ $label }}</a>@endforeach</div></div>
        <div class="calendar-grid" data-calendar-grid role="region" aria-label="Kalender konten"><div class="calendar {{ $mode }}">
            @foreach($days as $day)
                <div class="calendar-day {{ $day['date']->isToday()?'is-today':'' }}">
                    <a class="date-number" href="{{ route('records.create',['module'=>'posts','date'=>$day['date']->toDateString()]) }}">{{ $day['date']->translatedFormat('D, d') }} <span aria-hidden="true">＋</span></a>
                    @foreach($day['schedules'] as $schedule)
                        @if($canManageSchedules)<a class="calendar-item content-schedule" href="{{ route('calendar', ['edit_schedule' => $schedule->id, 'date' => $date->toDateString(), 'view' => $mode]) }}"><small>SEHARIAN · {{ $schedule->parity === 'even' ? 'GENAP' : 'GANJIL' }}</small><strong>{{ $schedule->branch?->name ?? 'Cabang' }} · {{ $schedule->editor_name_snapshot }}</strong><small>{{ $schedule->google_sync_status === 'synced' ? 'Google Calendar' : 'Tersimpan di OtakPlenger' }}</small></a>@else<div class="calendar-item content-schedule"><small>SEHARIAN · {{ $schedule->parity === 'even' ? 'GENAP' : 'GANJIL' }}</small><strong>{{ $schedule->branch?->name ?? 'Cabang' }} · {{ $schedule->editor_name_snapshot }}</strong><small>{{ $schedule->google_sync_status === 'synced' ? 'Google Calendar' : 'Tersimpan di OtakPlenger' }}</small></div>@endif
                    @endforeach
                    @foreach($day['posts'] as $post)<a class="calendar-item {{ $post->status }}" href="{{ route('records.edit',['posts',$post->id]) }}"><small>{{ $post->scheduled_at->timezone('Asia/Jakarta')->format('H:i') }} · {{ $post->platform }}</small><strong>{{ $post->title }}</strong><small>{{ $post->status }}</small></a>@endforeach
                    @foreach($day['lives'] as $live)<a class="calendar-item live_now" href="{{ route('records.edit',['lives',$live->id]) }}"><small>LIVE {{ $live->starts_at->timezone('Asia/Jakarta')->format('H:i') }}</small><strong>{{ $live->title }}</strong><small>{{ $live->platform }} · {{ $live->status }}</small></a>@endforeach
                </div>
            @endforeach
        </div></div>
        @php($hasAgenda = collect($days)->contains(fn ($day) => $day['schedules']->isNotEmpty() || $day['posts']->isNotEmpty() || $day['lives']->isNotEmpty()))
        <div class="calendar-agenda" data-calendar-agenda role="region" aria-label="Agenda konten">
            @if(! $hasAgenda)<div class="empty"><span aria-hidden="true">▦</span><h3>Belum ada jadwal di periode ini</h3><p>Jadwalkan konten atau sesi live agar muncul di agenda.</p></div>@else
                @foreach($days as $day)
                    @if($day['schedules']->isNotEmpty() || $day['posts']->isNotEmpty() || $day['lives']->isNotEmpty())
                        <section class="agenda-day {{ $day['date']->isToday()?'is-today':'' }}"><header><time datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->translatedFormat('l, d F') }}</time>@if($day['date']->isToday())<span class="badge scheduled">Hari ini</span>@endif</header>
                            @foreach($day['schedules'] as $schedule)
                                @if($canManageSchedules)<a class="agenda-item content-schedule" href="{{ route('calendar', ['edit_schedule' => $schedule->id, 'date' => $date->toDateString(), 'view' => $mode]) }}"><span class="agenda-time">Seharian</span><span class="agenda-main"><strong>{{ $schedule->branch?->name ?? 'Cabang' }} · {{ $schedule->editor_name_snapshot }}</strong><small>Jadwal tanggal {{ $schedule->parity === 'even' ? 'genap' : 'ganjil' }}</small></span><span class="badge {{ $schedule->google_sync_status === 'synced' ? 'active' : 'scheduled' }}">{{ $schedule->google_sync_status === 'synced' ? 'Google Calendar' : 'Tersimpan lokal' }}</span></a>@else<div class="agenda-item content-schedule"><span class="agenda-time">Seharian</span><span class="agenda-main"><strong>{{ $schedule->branch?->name ?? 'Cabang' }} · {{ $schedule->editor_name_snapshot }}</strong><small>Jadwal tanggal {{ $schedule->parity === 'even' ? 'genap' : 'ganjil' }}</small></span><span class="badge {{ $schedule->google_sync_status === 'synced' ? 'active' : 'scheduled' }}">{{ $schedule->google_sync_status === 'synced' ? 'Google Calendar' : 'Tersimpan lokal' }}</span></div>@endif
                            @endforeach
                            @foreach($day['posts'] as $post)<a class="agenda-item" href="{{ route('records.edit',['posts',$post->id]) }}"><time class="agenda-time">{{ $post->scheduled_at->timezone('Asia/Jakarta')->format('H:i') }}</time><span class="agenda-main"><strong>{{ $post->title }}</strong><small>{{ $post->platform }} · {{ $post->format }}</small></span><span class="badge {{ $post->status }}">{{ $post->status }}</span></a>@endforeach
                            @foreach($day['lives'] as $live)<a class="agenda-item" href="{{ route('records.edit',['lives',$live->id]) }}"><time class="agenda-time">{{ $live->starts_at->timezone('Asia/Jakarta')->format('H:i') }}</time><span class="agenda-main"><strong>{{ $live->title }}</strong><small>LIVE · {{ $live->platform }} · {{ $live->host }}</small></span><span class="badge live_now">{{ $live->status }}</span></a>@endforeach
                        </section>
                    @endif
                @endforeach
            @endif
        </div>
        <p class="footnote">Klik tanggal untuk membuat posting; klik jadwal genap/ganjil untuk mengedit. Semua waktu posting dalam WIB.</p>
    </div>
</section>
@endsection

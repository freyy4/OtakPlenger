<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title','Dashboard') · KONTENPRO</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<div class="shell">
<aside class="sidebar"><a class="brand" href="{{ route('dashboard') }}"><span class="brand-icon">K</span>KONTEN<span>PRO</span></a><div class="brand-caption">Ruang kerja konten bisnis Anda</div>
@auth
@if(auth()->user()->workspaces()->exists())
@php($workspaceOptions = auth()->user()->workspaces()->withCount('branches')->orderBy('workspaces.id')->get())
<form method="post" action="{{ route('workspace.switch') }}" class="workspace-switch">@csrf<label for="workspace">WORKSPACE</label><select id="workspace" name="workspace_id" aria-label="Workspace">@foreach($workspaceOptions as $w)<option value="{{ $w->id }}" @selected(session('workspace_id')==$w->id)>{{ $w->name }} · {{ $w->branches_count }} cabang</option>@endforeach</select><button class="text-button">Ganti workspace →</button></form>
@endif
<div class="nav-label">KELOLA KONTEN</div>
<nav>
@foreach([['dashboard','Dashboard','◈',null],['calendar','Penjadwalan Konten','▦',null],['records.index','Ide Konten','✧','ideas'],['records.index','Jadwal Posting','▤','posts'],['analytics','Analitik','↗',null],['records.index','Cabang','⌂','branches'],['records.index','Booster & Live','◉','boosters'],['social.index','Integrasi Medsos','⇄',null],['export','Ekspor Excel','↓',null]] as [$route,$label,$icon,$param])
<a class="{{ request()->routeIs($route) && (!$param || request()->route('module')===$param) ? 'active':'' }}" href="{{ route($route,$param) }}"><span>{{ $icon }}</span>{{ $label }}</a>
@endforeach
@if(app(\App\Services\WorkspaceContext::class)->role()==='admin')<a href="{{ route('members') }}"><span>♙</span>Anggota & Akses</a>@endif
</nav>
<div class="sidebar-bottom"><div class="avatar">{{ mb_substr(auth()->user()->name,0,1) }}</div><div><strong>{{ auth()->user()->name }}</strong><small>{{ app(\App\Services\WorkspaceContext::class)->role() }}</small></div><form method="post" action="{{ route('logout') }}">@csrf<button class="text-button" aria-label="Keluar">Keluar</button></form></div>
@endauth
</aside>
<main><header class="topbar"><span>Workspace <span class="muted">/</span> <strong>@yield('title','Dashboard')</strong></span><span class="timezone">● Asia/Jakarta · WIB</span></header><div class="page">
@if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><strong>Periksa kembali data Anda.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</div><footer>KONTENPRO <span>Konten terencana, bisnis berkembang.</span></footer></main></div>
</body></html>

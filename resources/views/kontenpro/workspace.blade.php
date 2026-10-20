@extends('kontenpro.layout')
@section('title','Workspace')
@section('content')<h1>Buat workspace</h1><form method="post" action="{{ route('workspace.store') }}" class="panel">@csrf<label>Nama bisnis / workspace<input name="name" required maxlength="100"></label><button class="button">Buat workspace</button></form>@endsection

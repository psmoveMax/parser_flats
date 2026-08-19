@extends('admin.layout')
@section('title', 'Логи')
@section('body')
<div class="top">
  <h1>Лог крона</h1>
  <span class="muted">{{ $path }}</span>
</div>
<pre class="pre">{{ $text !== '' ? $text : 'пока пусто' }}</pre>
@endsection

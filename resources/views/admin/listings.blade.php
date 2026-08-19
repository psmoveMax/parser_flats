@extends('admin.layout')
@section('title', 'Квартиры')
@section('body')
<div class="top">
  <h1>Библиотека</h1>
  <span class="muted">{{ $total }} шт.</span>
</div>
<p class="muted">Удаление убирает объявление из SQLite. Если оно снова попадёт в выдачу — уйдёт в Telegram как новое.</p>
<form class="search" method="get">
  <input type="search" name="q" value="{{ $q }}" placeholder="id, адрес, телефон, район…">
  <button class="btn" type="submit">Найти</button>
</form>
<div class="card table-wrap">
<table>
  <thead>
    <tr>
      <th>Когда</th><th>Район</th><th>Объект</th><th>Комнат</th><th>м²</th><th>Цена</th><th>Телефон</th><th></th>
    </tr>
  </thead>
  <tbody>
    @forelse ($rows as $r)
    <tr>
      <td>{{ $r['last_seen_at'] }}</td>
      <td>{{ $r['district'] }}</td>
      <td>
        <a href="{{ route('listing', $r['id']) }}">{{ $r['title'] }}</a><br>
        <span class="muted">{{ $r['address'] }}</span>
      </td>
      <td>{{ $r['rooms'] }}</td>
      <td>{{ $r['area_m2'] }}</td>
      <td>@if ($r['price_som']){{ $r['price_som'] }} сом@endif</td>
      <td>{{ $r['phone'] }}</td>
      <td>
        @if (!empty($r['url']))<a href="{{ $r['url'] }}" target="_blank">house.kg</a>@endif
        <form class="inline" method="post" action="{{ route('listing.delete', $r['id']) }}" onsubmit="return confirm('Удалить из базы? Если объявление снова попадёт в выдачу, оно уйдёт в Telegram как новое.');">
          @csrf
          <input type="hidden" name="q" value="{{ $q }}">
          <input type="hidden" name="page" value="{{ $page }}">
          <button class="btn danger small" type="submit">удалить</button>
        </form>
      </td>
    </tr>
    @empty
    <tr><td colspan="8" class="muted">Пусто</td></tr>
    @endforelse
  </tbody>
</table>
</div>
@if ($pages > 1)
<p>
  @if ($page > 1)<a href="{{ route('listings', array_filter(['q' => $q, 'page' => $page - 1])) }}">←</a>@endif
  {{ $page }} / {{ $pages }}
  @if ($page < $pages)<a href="{{ route('listings', array_filter(['q' => $q, 'page' => $page + 1])) }}">→</a>@endif
</p>
@endif
@endsection

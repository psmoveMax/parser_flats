@extends('admin.layout')
@section('title', $item['title'])
@section('body')
<div class="top">
  <h1>{{ $item['title'] }}</h1>
  <form method="post" action="{{ route('listing.delete', $item['id']) }}" onsubmit="return confirm('Удалить из базы?');">
    @csrf
    <button class="btn danger" type="submit">Удалить из базы</button>
  </form>
</div>
<div class="card">
  <p><b>ID:</b> {{ $item['id'] }}</p>
  <p><b>Район:</b> {{ $item['district'] }}<br>{{ $item['address'] }}</p>
  <p><b>Комнат:</b> {{ $item['rooms'] ?: '—' }} · <b>Площадь:</b> @if ($item['area_m2']){{ $item['area_m2'] }} м²@else—@endif</p>
  <p><b>Цена:</b> {{ $item['price_som'] }} сом @if (!empty($item['period']))/ {{ $item['period'] }}@endif</p>
  <p><b>Телефон:</b> {{ $item['phone'] }}</p>
  <p><b>Собственник:</b> {{ $item['ownership'] }} · {{ $item['series'] }} · {{ $item['condition'] }}</p>
  <p><b>Первый раз:</b> {{ $item['first_seen_at'] }} · <b>Последний:</b> {{ $item['last_seen_at'] }} · <b>В Telegram:</b> {{ $item['notified_at'] ?: 'ещё нет' }}</p>
  @if (!empty($item['url']))<p><a href="{{ $item['url'] }}" target="_blank">Открыть на house.kg</a></p>@endif
  @if (!empty($item['description']))<div class="desc">{{ $item['description'] }}</div>@endif
</div>
@endsection

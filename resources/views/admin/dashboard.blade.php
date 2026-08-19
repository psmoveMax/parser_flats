@extends('admin.layout')
@section('title', 'Мониторинг')
@section('body')
<div class="top">
  <div>
    <h1>Сервис</h1>
    <p class="muted">{{ $now }} · лог: {{ $logMtime }}</p>
  </div>
  <span class="pill {{ $health['status'] }}">{{ $health['status'] }} · {{ $health['detail'] }}</span>
</div>

<div class="grid">
  <div class="card"><div class="k">Статус парсера</div><div class="v">{{ $health['status'] }}</div></div>
  <div class="card"><div class="k">Квартир в базе</div><div class="v">{{ $health['listings'] }}</div></div>
  <div class="card"><div class="k">Районов</div><div class="v">{{ $health['districts'] }}</div></div>
  <div class="card"><div class="k">Клиентов TG</div><div class="v">{{ $health['clients'] }}</div></div>
</div>

<div class="card" style="margin-top:16px">
  <div class="k">Фильтр поиска</div>
  <p>{{ $searchLabel }}</p>
  <p class="muted">Районы: {{ $health['districts'] }} · клиенты Telegram: {{ $health['clients'] }}</p>
  <p><a class="btn ghost" href="{{ route('filter') }}">Изменить цену, комнаты, площадь</a></p>
</div>

<div class="card" style="margin-top:16px">
  <div class="k">Инфраструктура</div>
  <p>Cron каждые 15 мин: <b>{{ $cronOk ? 'есть' : 'нет' }}</b><br>
     Админка systemd: <b>{{ $adminUnit }}</b></p>
  <form method="post" action="{{ route('run-now') }}">
    @csrf
    <button class="btn clay" type="submit">Запустить прогон сейчас</button>
  </form>
</div>

<div class="card" style="margin-top:16px">
  <div class="k">Последние прогоны</div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Когда</th><th>Ок</th><th>Карточек</th><th>После фильтра</th><th>TG новых</th><th>TG ушло</th><th>Ошибка</th></tr>
      </thead>
      <tbody>
        @forelse ($runs as $r)
        <tr>
          <td>{{ optional($r->finished_at ?? $r->started_at)->format('Y-m-d H:i:s') }}</td>
          <td>{{ $r->ok === true ? 'да' : ($r->ok === null ? 'идёт' : 'нет') }}</td>
          <td>{{ $r->fetched }}</td>
          <td>{{ $r->accepted }}</td>
          <td>{{ $r->telegram_new }}</td>
          <td>{{ $r->telegram_sent }}</td>
          <td class="muted">{{ $r->error }}</td>
        </tr>
        @empty
        <tr><td colspan="7" class="muted">Пока нет прогонов</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection

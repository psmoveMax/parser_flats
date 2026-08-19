@extends('admin.layout')
@section('title', 'Районы')
@section('body')
<div class="top">
  <h1>Районы</h1>
</div>
<p class="muted">Мониторинг идёт только по включённым микрорайонам Бишкека (house.kg <code>child_district</code>).</p>

<div class="card">
  <div class="k">Сейчас включены</div>
  <div class="chips" style="margin-top:12px">
    @forelse ($enabled as $d)
      <div class="chip on">
        {{ $d->name }}
        <span class="muted">{{ $d->parent_name }}</span>
        <form class="inline" method="post">
          @csrf
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="child_id" value="{{ $d->child_id }}">
          <button class="btn danger small" type="submit">убрать</button>
        </form>
      </div>
    @empty
      <p class="muted">Список пуст — парсер возьмёт районы по умолчанию</p>
    @endforelse
  </div>
</div>

<form class="search" method="get" style="margin-top:18px">
  <input type="search" name="q" value="{{ $q }}" placeholder="Найти район: КНУ, Джал, Восток-5…">
  <button class="btn" type="submit">Искать</button>
</form>

<div class="catalog">
  @if (!is_null($catalog))
    <div class="card">
      <div class="k">Найдено: {{ count($catalog) }}</div>
      <div class="chips" style="margin-top:12px">
        @foreach ($catalog as $item)
          <div class="chip {{ in_array($item['child_id'], $enabledIds, true) ? 'on' : '' }}">
            {{ $item['name'] }} <span class="muted">{{ $item['parent_name'] }}</span>
            @if (!in_array($item['child_id'], $enabledIds, true))
            <form class="inline" method="post">
              @csrf
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="child_id" value="{{ $item['child_id'] }}">
              <input type="hidden" name="q" value="{{ $q }}">
              <button class="btn small" type="submit">добавить</button>
            </form>
            @endif
          </div>
        @endforeach
      </div>
    </div>
  @else
    @foreach ($groups as [$pid, $pname, $items])
      <div class="group card">
        <h3>{{ $pname }}</h3>
        <div class="chips">
          @foreach ($items as $item)
            <div class="chip {{ in_array($item['child_id'], $enabledIds, true) ? 'on' : '' }}">
              {{ $item['name'] }}
              @if (!in_array($item['child_id'], $enabledIds, true))
              <form class="inline" method="post">
                @csrf
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="child_id" value="{{ $item['child_id'] }}">
                <button class="btn small" type="submit">добавить</button>
              </form>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  @endif
</div>
@endsection

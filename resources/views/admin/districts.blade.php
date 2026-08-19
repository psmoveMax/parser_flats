@extends('admin.layout')
@section('title', 'Районы')
@section('head')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endsection
@section('body')
<div class="top">
  <h1>Районы</h1>
  <span class="pill" id="district-count" data-total="{{ $total }}">включено {{ count($enabledIds) }} из {{ $total }}</span>
</div>
<p class="muted">Кликни микрорайон на карте — попадёт в фильтр house.kg (<code>child_district</code>). Зоны — окрестность точки с сайта, не кадастр.</p>

<div class="district-layout">
  <div class="district-map-col">
    <div class="map-toolbar">
      <label class="chk"><input type="checkbox" id="toggle-cells" checked> зоны</label>
      <label class="chk"><input type="checkbox" id="toggle-labels"> названия</label>
      <button class="btn ghost small" type="button" id="fit-enabled">к выбранным</button>
      <button class="btn small" type="button" id="add-visible">включить видимые</button>
    </div>
    <div class="map-frame card" id="district-map" role="application" aria-label="Карта микрорайонов Бишкека"></div>
    <div class="map-legend" id="map-legend"></div>
  </div>

  <aside class="district-side">
    <div class="card enabled-card">
      <div class="k">Сейчас включены</div>
      <div class="chips" id="enabled-chips" style="margin-top:12px">
        @forelse ($enabled as $d)
          <div class="chip on" data-child-id="{{ $d->child_id }}">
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
          <p class="muted" data-empty-enabled>Список пуст — парсер возьмёт районы по умолчанию</p>
        @endforelse
      </div>
    </div>

    <form class="search" method="get" id="district-search-form" style="margin-top:14px">
      <input type="search" name="q" id="district-q" value="{{ $q }}" placeholder="Найти: КНУ, Джал, Восток-5…" autocomplete="off">
      <button class="btn" type="submit">Искать</button>
    </form>

    <div class="catalog" id="district-catalog">
      @foreach ($groups as [$pid, $pname, $items])
        <div class="group card" data-parent-id="{{ $pid }}">
          <div class="group-head">
            <h3>{{ $pname }} <span class="muted" data-parent-count></span></h3>
            <div class="group-actions">
              <form class="inline" method="post">
                @csrf
                <input type="hidden" name="action" value="add_parent">
                <input type="hidden" name="parent_id" value="{{ $pid }}">
                <button class="btn small" type="submit" data-parent-action="add_parent" data-parent-id="{{ $pid }}">все</button>
              </form>
              <form class="inline" method="post">
                @csrf
                <input type="hidden" name="action" value="remove_parent">
                <input type="hidden" name="parent_id" value="{{ $pid }}">
                <button class="btn ghost small" type="submit" data-parent-action="remove_parent" data-parent-id="{{ $pid }}">снять</button>
              </form>
            </div>
          </div>
          <div class="chips">
            @foreach ($items as $item)
              <div class="chip {{ in_array($item['child_id'], $enabledIds, true) ? 'on' : '' }}"
                   data-child-id="{{ $item['child_id'] }}"
                   data-parent-id="{{ $item['parent_id'] }}"
                   data-name="{{ $item['name'] }}">
                {{ $item['name'] }}
                @if (!in_array($item['child_id'], $enabledIds, true))
                <form class="inline" method="post">
                  @csrf
                  <input type="hidden" name="action" value="add">
                  <input type="hidden" name="child_id" value="{{ $item['child_id'] }}">
                  <button class="btn small" type="submit">добавить</button>
                </form>
                @else
                <form class="inline" method="post">
                  @csrf
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="child_id" value="{{ $item['child_id'] }}">
                  <button class="btn danger small" type="submit">убрать</button>
                </form>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
  </aside>
</div>

<script type="application/json" id="district-data">{!! json_encode($mapData, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR) !!}</script>
@endsection
@section('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('js/districts-map.js') }}"></script>
@endsection

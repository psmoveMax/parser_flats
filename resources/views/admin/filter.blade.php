@extends('admin.layout')
@section('title', 'Фильтр')
@section('body')
<div class="top">
  <h1>Фильтр поиска</h1>
</div>
<p class="muted">Эти параметры уходят в house.kg на каждом прогоне. Пустая площадь — без ограничения. Нижняя цена отсекает посуточную аренду.</p>
<p class="muted">Сейчас: {{ $searchLabel }}</p>

<form method="post" class="card">
  @csrf
  <div class="form-grid">
    <label>Цена от, сом
      <input type="number" name="price_from" min="0" step="1000" value="{{ $settings['price_from'] }}" required>
    </label>
    <label>Цена до, сом
      <input type="number" name="price_to" min="0" step="1000" value="{{ $settings['price_to'] }}" required>
    </label>
    <div class="span-2">
      <div class="k">Комнаты</div>
      <p class="muted" style="margin:6px 0 10px">На house.kg нет value <code>4</code>: 4-комн. = <code>5</code>, 5-комн. = <code>6</code>, 6+ = <code>7</code>.</p>
      <div class="checks">
        @foreach ($roomOptions as [$value, $label])
        <label class="chip {{ in_array($value, $selectedRooms, true) ? 'on' : '' }}">
          <input type="checkbox" name="rooms[]" value="{{ $value }}" @checked(in_array($value, $selectedRooms, true))>
          {{ $label }}
        </label>
        @endforeach
      </div>
    </div>
    <label>Площадь от, м²
      <input type="number" name="square_from" min="0" step="1" value="{{ $settings['square_from'] }}" placeholder="не задано">
    </label>
    <label>Площадь до, м²
      <input type="number" name="square_to" min="0" step="1" value="{{ $settings['square_to'] }}" placeholder="не задано">
    </label>
  </div>
  <p style="margin-top:16px">
    <button class="btn clay" type="submit">Сохранить фильтр</button>
  </p>
</form>

<div class="card" style="margin-top:16px">
  <div class="k">Как это выглядит на house.kg</div>
  <p class="muted" style="word-break:break-all">{{ $previewUrl }}</p>
  <p><a href="{{ $previewUrl }}" target="_blank" rel="noopener">Открыть выдачу</a></p>
</div>
@endsection

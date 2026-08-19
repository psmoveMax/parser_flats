@extends('admin.layout')
@section('title', 'Клиенты Telegram')
@section('body')
<div class="top"><h1>Клиенты</h1></div>
<p class="muted">Новые квартиры уходят всем включённым id. Старые объявления из базы повторно не шлём. Человек должен написать боту /start.</p>

<div class="card">
  <form method="post" class="search">
    @csrf
    <input type="hidden" name="action" value="add">
    <input name="chat_id" placeholder="Telegram user id, например 123456789" required>
    <input name="name" placeholder="Имя (необязательно)">
    <button class="btn" type="submit">Добавить</button>
  </form>
</div>

<div class="card" style="margin-top:16px">
<table>
  <thead><tr><th>ID</th><th>Имя</th><th>Добавлен</th><th></th></tr></thead>
  <tbody>
    @forelse ($rows as $c)
    <tr>
      <td>{{ $c->chat_id }}</td>
      <td>{{ $c->name }}</td>
      <td>{{ optional($c->created_at)->format('Y-m-d H:i:s') }}</td>
      <td>
        <form class="inline" method="post">
          @csrf
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="chat_id" value="{{ $c->chat_id }}">
          <button class="btn danger small" type="submit">удалить</button>
        </form>
      </td>
    </tr>
    @empty
    <tr><td colspan="4" class="muted">Нет клиентов</td></tr>
    @endforelse
  </tbody>
</table>
</div>
@endsection

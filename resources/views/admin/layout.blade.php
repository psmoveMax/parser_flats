<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'House.kg монитор')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
  @yield('head')
</head>
<body>
<div class="layout">
  <aside class="side">
    <p class="brand">House.kg<span>аренда · Бишкек</span></p>
    <nav class="nav">
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Мониторинг</a>
      <a href="{{ route('filter') }}" class="{{ request()->routeIs('filter') ? 'active' : '' }}">Фильтр</a>
      <a href="{{ route('districts') }}" class="{{ request()->routeIs('districts') ? 'active' : '' }}">Районы</a>
      <a href="{{ route('listings') }}" class="{{ request()->routeIs('listings', 'listing', 'listing.delete') ? 'active' : '' }}">Квартиры</a>
      <a href="{{ route('clients') }}" class="{{ request()->routeIs('clients') ? 'active' : '' }}">Клиенты Telegram</a>
      <a href="{{ route('logs') }}" class="{{ request()->routeIs('logs') ? 'active' : '' }}">Логи</a>
      <a href="{{ route('logout') }}">Выйти</a>
    </nav>
    @if (!empty($health))
    <div class="side-foot">
      статус: {{ $health['status'] }}<br>
      {{ $health['detail'] }}
    </div>
    @endif
  </aside>
  <main class="main">
    @if (session('ok'))
      <div class="flash ok">{{ session('ok') }}</div>
    @endif
    @if (session('error'))
      <div class="flash error">{{ session('error') }}</div>
    @endif
    @yield('body')
  </main>
</div>
@yield('scripts')
</body>
</html>

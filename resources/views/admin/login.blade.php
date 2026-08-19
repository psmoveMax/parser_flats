<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Вход · House.kg монитор</title>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login">
  <div class="login-box">
    <h1>House.kg</h1>
    <p class="muted">Админка мониторинга аренды</p>
    @if (session('error') || !empty($error))
      <div class="flash error">{{ session('error') ?? $error }}</div>
    @endif
    <form method="post">
      @csrf
      <input type="password" name="password" placeholder="Пароль" autofocus required>
      <button class="btn" type="submit">Войти</button>
    </form>
  </div>
</body>
</html>

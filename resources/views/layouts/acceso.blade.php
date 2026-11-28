<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('titulo') · Pollos RR&amp;J</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login">
    <div class="login-card">
        <img class="dibujo-tarjeta" src="{{ dibujo(trim($__env->yieldContent('dibujo', 'pollo'))) }}" alt="">
        @yield('tarjeta')
    </div>
</main>
</body>
</html>

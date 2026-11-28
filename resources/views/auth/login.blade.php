<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Ingresar · Pollos RR&amp;J</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login">
    <form class="login-card" id="form-login" method="POST" action="{{ route('login.entrar') }}" novalidate>
        @csrf

        <div class="login-head">
            <img class="login-logo" src="{{ asset('img/logo.svg') }}" alt="">
            <h1>Pollos <span>RR&amp;J</span></h1>
        </div>
        <p class="lema">Panel administrativo</p>

        @if (session('ok'))
            <div class="banner ok" role="status">{{ session('ok') }}</div>
        @endif

        <label class="field"><span>Usuario</span>
            <input id="usuario" name="usuario" type="text" maxlength="50" required autofocus
                   autocomplete="username" autocapitalize="none" spellcheck="false"
                   value="{{ old('usuario') }}">
        </label>

        <label class="field"><span>Contraseña</span>
            <span class="clave">
                <input id="password" name="password" type="password" maxlength="255" required autocomplete="current-password">
                <button type="button" id="ver-clave" class="clave__ver" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
            </span>
        </label>

        <p class="err" role="alert">{{ $errors->first() }}</p>
        <button class="btn primary block" id="enviar" type="submit">Ingresar</button>
        <a class="enlace" href="{{ route('recuperar') }}">¿Olvidé mi contraseña?</a>

        <div class="alterno">
            <p>¿No tienes usuario?</p>
            <a class="btn block" href="{{ route('registro') }}">Crear usuario</a>
        </div>
    </form>
</main>
<script src="{{ asset('js/login.js') }}"></script>
</body>
</html>

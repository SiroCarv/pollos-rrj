<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Crear usuario · Pollos RR&amp;J</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<main class="login">
    <form class="login-card" method="POST" action="{{ route('registro.guardar') }}" novalidate>
        @csrf

        <div class="login-head">
            <img class="login-logo" src="{{ dibujo('pedido') }}" alt="">
            <h1>Crear <span>usuario</span></h1>
        </div>
        <p class="lema">La propietaria aprobará tu acceso</p>

        <label class="field"><span>Nombre completo</span>
            <input name="nombre_completo" type="text" maxlength="100" required autofocus autocomplete="name" value="{{ old('nombre_completo') }}">
            @error('nombre_completo')<p class="err-campo" role="alert">{{ $message }}</p>@enderror
        </label>

        <label class="field"><span>Usuario</span>
            <input name="usuario" type="text" maxlength="50" required autocomplete="username" autocapitalize="none" spellcheck="false" value="{{ old('usuario') }}">
            @error('usuario')<p class="err-campo" role="alert">{{ $message }}</p>@enderror
        </label>

        <label class="field"><span>Correo</span>
            <input name="email" type="email" maxlength="100" required autocomplete="email" autocapitalize="none" spellcheck="false" value="{{ old('email') }}">
            <small class="nota">Solo se usa si olvidas tu contraseña.</small>
            @error('email')<p class="err-campo" role="alert">{{ $message }}</p>@enderror
        </label>

        <label class="field"><span>Contraseña</span>
            <input name="password" type="password" maxlength="255" required autocomplete="new-password">
            @error('password')<p class="err-campo" role="alert">{{ $message }}</p>@enderror
        </label>

        <label class="field"><span>Repetir contraseña</span>
            <input name="password_confirmation" type="password" maxlength="255" required autocomplete="new-password">
        </label>

        <label class="field"><span>Rol solicitado</span>
            <select name="rol" required>
                @foreach ($roles as $r)
                    <option value="{{ $r }}" {{ old('rol', 'Cajera') === $r ? 'selected' : '' }}>{{ $r }}</option>
                @endforeach
            </select>
            @error('rol')<p class="err-campo" role="alert">{{ $message }}</p>@enderror
        </label>

        <p class="nota">Tu cuenta quedará pendiente hasta que la propietaria la apruebe.</p>
        <button class="btn primary block" type="submit">Registrarme</button>
        <a class="enlace" href="{{ route('login') }}">Ya tengo usuario · Ingresar</a>
    </form>
</main>
</body>
</html>

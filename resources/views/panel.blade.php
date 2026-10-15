@php
    $iniciales = collect(preg_split('/\s+/', trim($usuario->nombre_completo)))
        ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $primerNombre = explode(' ', trim($usuario->nombre_completo))[0];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Panel principal · Pollos RR&amp;J</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
</head>
<body>
<header class="barra">
    <div class="barra__marca">
        <img src="{{ asset('img/logo.svg') }}" alt="" width="36" height="36">
        <span>Pollos RR&amp;J</span>
    </div>
    <div class="barra__usuario">
        <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
        <span class="barra__datos">
            <strong>{{ $usuario->nombre_completo }}</strong>
            <small>{{ $roles->implode(' · ') }}</small>
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="boton boton--claro">Cerrar sesión</button>
        </form>
    </div>
</header>

<main class="panel">
    <h1>Hola, {{ $primerNombre }}</h1>
    <p class="panel__sub">Estos son los módulos disponibles para tu rol.</p>

    <div class="modulos">
        @foreach ($modulos as $m)
            <article class="modulo{{ $m['disponible'] ? '' : ' modulo--pronto' }}">
                <h2>{{ $m['titulo'] }}</h2>
                <p>{{ $m['detalle'] }}</p>
                <span class="etiqueta">{{ $m['disponible'] ? 'Disponible' : 'Próximamente' }}</span>
            </article>
        @endforeach
    </div>
</main>
</body>
</html>

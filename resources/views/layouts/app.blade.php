@php
    $usuarioActual = auth()->user();
    $iniciales = collect(preg_split('/\s+/', trim($usuarioActual->nombre_completo)))
        ->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $rolesActual = $usuarioActual->roles()->orderBy('rol.id')->pluck('nombre');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('titulo') · Pollos RR&amp;J</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sistema.css') }}">
</head>
<body>
<header class="barra">
    <a class="barra__marca" href="{{ route('panel') }}">
        <img src="{{ asset('img/logo.svg') }}" alt="" width="36" height="36">
        <span>Pollos RR&amp;J</span>
    </a>
    <div class="barra__usuario">
        <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
        <span class="barra__datos">
            <strong>{{ $usuarioActual->nombre_completo }}</strong>
            <small>{{ $rolesActual->implode(' · ') }}</small>
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="boton boton--claro">Cerrar sesión</button>
        </form>
    </div>
</header>

@hasSection('web')
    <div class="web{{ request()->routeIs('panel') ? ' web--solo' : '' }}">
        @unless (request()->routeIs('panel'))
            @include('partials.menu-web')
        @endunless
        <main class="web__contenido">
            @include('partials.avisos')
            @yield('web')
        </main>
    </div>
@else
    <main class="movil">
        <div class="movil__cabecera">
            @hasSection('atras')
                <a class="movil__atras" href="@yield('atras')" aria-label="Volver">&lsaquo;</a>
            @endif
            <h1>@yield('titulo')</h1>
            @hasSection('paso')<span class="movil__paso">@yield('paso')</span>@endif
        </div>
        @include('partials.avisos')
        @yield('contenido')
    </main>
@endif
@stack('scripts')
</body>
</html>

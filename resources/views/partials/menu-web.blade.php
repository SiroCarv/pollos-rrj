@php
    $rolesMenu = auth()->user()->roles()->pluck('nombre');
@endphp
{{-- Los módulos que el rol no incluye se muestran deshabilitados (W11). --}}
<nav class="web__menu" aria-label="Menú del panel">
    <a class="web__enlace" href="{{ route('panel') }}"><img src="{{ dibujo('pollo') }}" alt="">Inicio</a>
    @foreach (\App\Http\Controllers\PanelController::MODULOS as $m)
        @if ($rolesMenu->intersect($m['roles'])->isEmpty())
            <span class="web__enlace web__enlace--bloq" aria-disabled="true"><img src="{{ dibujo($m['dibujo']) }}" alt="">{{ $m['titulo'] }}</span>
        @else
            <a class="web__enlace{{ request()->routeIs($m['patron']) ? ' web__enlace--activo' : '' }}" href="{{ route($m['ruta']) }}"><img src="{{ dibujo($m['dibujo']) }}" alt="">{{ $m['titulo'] }}</a>
        @endif
    @endforeach
</nav>

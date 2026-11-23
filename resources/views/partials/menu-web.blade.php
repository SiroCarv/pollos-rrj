@php
    $enlaces = [
        ['Zonas de delivery', 'zonas.*', 'zonas.index'],
        ['Usuarios y roles', 'usuarios.*', 'usuarios.index'],
    ];
    // Solo la propietaria usa el panel web; con otro rol el menú se muestra deshabilitado.
    $esPropietaria = auth()->user()->roles()->where('nombre', 'Propietaria')->exists();
@endphp
<nav class="web__menu" aria-label="Menú del panel">
    @if ($esPropietaria)
        <a class="web__enlace" href="{{ route('panel') }}">&lsaquo; Inicio</a>
    @endif
    @foreach ($enlaces as [$texto, $patron, $ruta])
        @if (! $esPropietaria)
            <span class="web__enlace web__enlace--bloq" aria-disabled="true">{{ $texto }}</span>
        @else
            <a class="web__enlace{{ request()->routeIs($patron) ? ' web__enlace--activo' : '' }}" href="{{ route($ruta) }}">{{ $texto }}</a>
        @endif
    @endforeach
</nav>

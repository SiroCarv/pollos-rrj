@php
    $enlaces = [
        ['Resumen del día', null],
        ['Historial de pedidos', null],
        ['Platos más vendidos', 'reportes.platos'],
        ['Horas de mayor demanda', 'reportes.horas'],
        ['Menú y tarifas', null],
        ['Compras de bebidas', 'compras.index'],
        ['Usuarios y roles', 'usuarios.index'],
    ];
    // Solo la propietaria usa el panel web; con otro rol el menú se muestra deshabilitado.
    $esPropietaria = auth()->user()->roles()->where('nombre', 'Propietaria')->exists();
@endphp
<nav class="web__menu" aria-label="Menú del panel">
    @if ($esPropietaria)
        <a class="web__enlace" href="{{ route('panel') }}">&lsaquo; Inicio</a>
    @endif
    @foreach ($enlaces as [$texto, $ruta])
        @if (! $esPropietaria)
            <span class="web__enlace web__enlace--bloq" aria-disabled="true">{{ $texto }}</span>
        @elseif ($ruta)
            <a class="web__enlace{{ request()->routeIs($ruta) ? ' web__enlace--activo' : '' }}" href="{{ route($ruta) }}">{{ $texto }}</a>
        @else
            <span class="web__enlace web__enlace--pronto" title="Se construye en el sprint 5">{{ $texto }}</span>
        @endif
    @endforeach
</nav>

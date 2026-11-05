@php
    $enlaces = [
        ['Resumen del día', null],
        ['Historial de pedidos', null],
        ['Platos más vendidos', 'reportes.platos'],
        ['Horas de mayor demanda', 'reportes.horas'],
        ['Menú y tarifas', null],
        ['Compras de bebidas', 'compras.index'],
        ['Caja y arqueo', 'caja.index'],
        ['Usuarios y roles', 'usuarios.index'],
    ];
@endphp
<nav class="web__menu" aria-label="Menú del panel">
    <a class="web__enlace" href="{{ route('panel') }}">&lsaquo; Inicio</a>
    @foreach ($enlaces as [$texto, $ruta])
        @if ($ruta)
            <a class="web__enlace{{ request()->routeIs($ruta) ? ' web__enlace--activo' : '' }}" href="{{ route($ruta) }}">{{ $texto }}</a>
        @else
            <span class="web__enlace web__enlace--pronto" title="Se construye en el sprint 5">{{ $texto }}</span>
        @endif
    @endforeach
</nav>

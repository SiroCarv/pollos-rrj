@extends('layouts.app')
@section('titulo', 'Pedido N° ' . $pedido->id)
@section('web')
@include('partials.cabecera', ['titulo' => 'Pedido N° ' . $pedido->id, 'dibujo' => 'pedido'])
<a class="enlace-volver" href="{{ route('historial.index', $filtros) }}">&lt; Volver al historial</a>

<div class="dos-col">
    <div class="tarjeta">
        <h2>Datos del pedido</h2>
        <p>Fecha de trabajo: {{ $pedido->fecha_trabajo->format('d/m/Y') }}</p>
        <p>Hora: {{ $pedido->fecha_hora_pedido->format('H:i') }}</p>
        <p>Canal: {{ $pedido->canal_texto }}</p>
        <p>Entrega: {{ $pedido->entrega_texto }}{{ $pedido->zona ? ' · barrio ' . $pedido->zona->nombre : '' }}</p>
        @if ($pedido->cliente_nombre || $pedido->cliente_telefono)
            <p>Cliente: {{ collect([$pedido->cliente_nombre, $pedido->cliente_telefono])->filter()->implode(' · ') }}</p>
        @endif
        @if ($pedido->metodo_pago === 'efectivo')
            <p>Pago: efectivo{{ $pedido->monto_recibido !== null ? ' (recibido Bs ' . dinero($pedido->monto_recibido) . ', cambio Bs ' . dinero($pedido->cambio) . ')' : '' }}</p>
        @elseif ($pedido->metodo_pago === 'qr')
            <p>Pago: QR (Bs {{ dinero($pedido->monto_qr ?? $pedido->total) }})</p>
        @elseif ($pedido->metodo_pago === 'mixto')
            <p>Pago: mixto (efectivo Bs {{ dinero($pedido->monto_efectivo) }}, QR Bs {{ dinero($pedido->monto_qr) }})</p>
        @endif
        @if ($billetes !== '')
            <p>Recibido: {{ $billetes }}</p>
        @endif
        <p>Estado: {{ $pedido->estado_texto }}</p>
        <p>Registró: {{ $pedido->usuario?->nombre_completo ?? '—' }}</p>
        <p>Caja: {{ $pedido->arqueo_caja_id ? 'N° ' . $pedido->arqueo_caja_id : '—' }}</p>
    </div>

    <div class="tabla-ancha">
        <table class="tabla">
            <thead>
                <tr><th>Detalle</th><th>Cant.</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($lineas as $l)
                    <tr><td>{{ $l['nombre'] }}</td><td>{{ $l['cantidad'] }}</td><td>Bs {{ dinero($l['subtotal']) }}</td></tr>
                @endforeach
                @if ($tarifa > 0)
                    <tr><td>Tarifa de moto{{ $pedido->zona ? ' (' . $pedido->zona->nombre . ')' : '' }}</td><td></td><td>Bs {{ dinero($tarifa) }}</td></tr>
                @endif
                @if ($lluvia > 0)
                    <tr><td>Recargo de lluvia</td><td></td><td>Bs {{ dinero($lluvia) }}</td></tr>
                @endif
            </tbody>
            <tfoot>
                <tr><th>TOTAL</th><th></th><th>Bs {{ dinero($pedido->total) }}</th></tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection

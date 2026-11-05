@extends('layouts.app')
@section('titulo', 'Pedido N° ' . $pedido->id)
@section('atras', route('pedidos.lista'))
@section('contenido')
<p>{{ $pedido->canal_texto }} · {{ $pedido->entrega_texto }}{{ $pedido->zona ? ' · ' . $pedido->zona->nombre : '' }}<br>
<span class="ayuda">Fecha de trabajo: {{ $pedido->fecha_trabajo->format('d/m/Y') }}</span></p>

<ol class="estados">
    @foreach (['pendiente' => 'Pendiente', 'en_preparacion' => 'Prep.', 'listo' => 'Listo', 'entregado' => 'Entreg.'] as $k => $t)
        <li class="{{ $pedido->estado === $k ? 'estados__actual' : '' }}">{{ $t }}</li>
    @endforeach
</ol>
@if ($pedido->estado === 'anulado')<p><strong>Pedido anulado.</strong></p>@endif

<div class="tarjeta">
    @foreach ($pedido->detalles as $d)
        <div class="fila"><span>{{ $d->producto->nombre_corto }}{{ $d->pura_papa ? ' (pura papa)' : '' }}{{ $d->cantidad > 1 ? ' x' . $d->cantidad : '' }}</span><span>Bs {{ dinero($d->subtotal) }}</span></div>
    @endforeach
    @if ($pedido->costo_delivery > 0)
        <div class="fila"><span>Tarifa de moto{{ $pedido->hay_lluvia ? ' + lluvia' : '' }}</span><span>Bs {{ dinero($pedido->costo_delivery) }}</span></div>
    @endif
    <div class="fila fila--total"><span>Total ({{ $pedido->metodo_pago === 'qr' ? 'QR' : 'efectivo' }})</span><strong>Bs {{ dinero($pedido->total) }}</strong></div>
</div>

<div class="acciones">
    <form method="POST" action="{{ route('pedidos.entregar', $pedido) }}">
        @csrf
        <button class="boton boton--bloque" type="submit" {{ $pedido->estado === 'listo' ? '' : 'disabled' }}>Marcar como entregado</button>
    </form>
    @if ($pedido->estado !== 'entregado' && $pedido->estado !== 'anulado' && $pedido->estado !== 'listo')
        <p class="ayuda">Se habilita cuando cocina lo marca listo.</p>
    @endif
</div>
@endsection

@extends('layouts.app')
@section('titulo', 'Pedido registrado')
@section('contenido')
<h2 class="pedido-num">Pedido N° {{ $pedido->id }}</h2>
<p><strong>Estado: {{ $pedido->estado_texto }}</strong></p>
<div class="tarjeta">
    <strong>Comanda</strong>
    <div class="fila"><span>Canal</span><span>{{ $pedido->canal_texto }}</span></div>
    <div class="fila"><span>Entrega</span><span>{{ $pedido->entrega_texto }}</span></div>
    @if ($pedido->zona)
        <div class="fila"><span>Barrio</span><span>{{ $pedido->zona->nombre }}{{ $pedido->hay_lluvia ? ' (lluvia activada)' : '' }}</span></div>
    @endif
    <div class="fila"><span>Pago</span><span>{{ $pedido->metodo_pago === 'efectivo' ? 'Efectivo · Cambio Bs ' . dinero($pedido->cambio) : 'QR' }}</span></div>
    <div class="fila"><span>Fecha de trabajo</span><span>{{ $pedido->fecha_trabajo->format('d/m/Y') }}</span></div>
    <div class="fila fila--total"><span>Total cobrado</span><strong>Bs {{ dinero($pedido->total) }}</strong></div>
</div>
<p class="ayuda">Enviado a la cola de cocina.</p>
<div class="acciones">
    <a class="boton boton--bloque" href="{{ route('pedidos.nuevo') }}">Nuevo pedido</a>
    <a class="boton boton--claro boton--bloque" href="{{ route('pedidos.lista') }}">Ver pedidos del día</a>
</div>
@endsection

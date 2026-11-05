@extends('layouts.app')
@section('titulo', 'Resumen del pedido')
@section('atras', $datos['tipo_entrega'] === 'delivery' ? route('pedidos.delivery') : route('pedidos.canal'))
@section('contenido')
<div class="tarjeta">
    <strong>Pedido nuevo · {{ \App\Models\Pedido::CANALES[$datos['tipo_pedido']] }} · {{ \App\Models\Pedido::ENTREGAS[$datos['tipo_entrega']] }}</strong>
    <p class="ayuda">
        @if ($calculo['zona'])Barrio: {{ $calculo['zona']->nombre }} · @endif
        Fecha de trabajo: {{ $fecha->format('d/m/Y') }}
    </p>
    @foreach ($calculo['lineas'] as $l)
        <div class="fila"><span>{{ $l['nombre'] }}{{ $l['cantidad'] > 1 ? ' x' . $l['cantidad'] : '' }}</span><span>Bs {{ dinero($l['subtotal']) }}</span></div>
    @endforeach
    <div class="fila fila--total"><span>Subtotal</span><strong>Bs {{ dinero($calculo['subtotal']) }}</strong></div>
    @if ($calculo['zona'])
        <div class="fila"><span>Tarifa de moto ({{ $calculo['zona']->nombre }})</span><span>Bs {{ dinero($calculo['tarifa']) }}</span></div>
        @if ($calculo['recargo'] > 0)
            <div class="fila"><span>Recargo de lluvia</span><span>Bs {{ dinero($calculo['recargo']) }}</span></div>
        @endif
    @endif
</div>

<div class="total-caja">
    <small>TOTAL A INFORMAR AL CLIENTE</small>
    <strong>Bs {{ dinero($calculo['total']) }}</strong>
</div>

<div class="acciones acciones--dos">
    <a class="boton boton--claro" href="{{ route('pedidos.platos') }}">Editar</a>
    <a class="boton" href="{{ route('pedidos.cobro') }}">Cobrar</a>
</div>
@endsection

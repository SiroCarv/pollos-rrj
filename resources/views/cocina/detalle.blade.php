@extends('layouts.app')
@section('titulo', 'Pedido N° ' . $pedido->id)
@section('atras', route('cocina.cola'))
@section('contenido')
<p><strong>{{ $pedido->entrega_texto }} · {{ $pedido->canal_texto }}{{ $pedido->zona ? ' · ' . $pedido->zona->nombre : '' }}</strong><br>
<span class="ayuda">Llegó {{ $pedido->fecha_hora_pedido->format('H:i') }} · hace {{ max(0, (int) $pedido->fecha_hora_pedido->diffInMinutes(now())) }} min
@if ($pedido->fecha_hora_cocina_inicio) · Preparación iniciada {{ $pedido->fecha_hora_cocina_inicio->format('H:i') }}@endif</span></p>

<div class="tarjeta">
    @foreach ($pedido->detalles as $d)
        <div>{{ $d->cantidad }} {{ $d->producto->nombre_corto }}{{ $d->pura_papa ? ' (pura papa)' : '' }}</div>
    @endforeach
</div>
<p><strong>Estado: {{ $pedido->estado_texto }}</strong></p>

<div class="acciones">
    @if ($pedido->estado === 'pendiente')
        <form method="POST" action="{{ route('cocina.iniciar', $pedido) }}">@csrf<button class="boton boton--bloque" type="submit">Iniciar preparación</button></form>
        <a class="boton boton--claro boton--bloque" href="{{ route('cocina.cola') }}">Volver a la cola</a>
    @elseif ($pedido->estado === 'en_preparacion')
        <form method="POST" action="{{ route('cocina.listo', $pedido) }}">@csrf<button class="boton boton--bloque" type="submit">Marcar como listo</button></form>
        <p class="ayuda">Ya no se puede anular este pedido.</p>
    @else
        <a class="boton boton--claro boton--bloque" href="{{ route('cocina.cola') }}">Volver a la cola</a>
    @endif
</div>
@endsection

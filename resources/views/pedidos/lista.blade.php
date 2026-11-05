@extends('layouts.app')
@section('titulo', 'Pedidos del día')
@section('atras', route('panel'))
@section('contenido')
<form method="GET" action="{{ route('pedidos.lista') }}" class="filtro">
    <label>Estado
        <select class="campo" name="estado" onchange="this.form.submit()">
            <option value="">Todos</option>
            @foreach (\App\Models\Pedido::ESTADOS as $k => $t)
                <option value="{{ $k }}" {{ $estado === $k ? 'selected' : '' }}>{{ $t }}</option>
            @endforeach
        </select>
    </label>
</form>
<p class="ayuda">Fecha de trabajo: {{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}</p>

@forelse ($pedidos as $p)
    <a class="pedido-card pedido-card--{{ $p->estado }}" href="{{ route('pedidos.detalle', $p) }}">
        <div class="fila"><strong>N° {{ $p->id }}</strong><strong>Bs {{ dinero($p->total) }}</strong></div>
        <div>{{ $p->canal_texto }} · {{ $p->entrega_texto }}</div>
        <div>Estado: {{ $p->estado_texto }}@if ($p->estado === 'listo') <span class="etiqueta etiqueta--ok">Listo para entregar</span>@endif</div>
    </a>
@empty
    <p class="ayuda">No hay pedidos con ese filtro en esta jornada.</p>
@endforelse

<div class="acciones"><a class="boton boton--bloque" href="{{ route('pedidos.nuevo') }}">Nuevo pedido</a></div>
@endsection

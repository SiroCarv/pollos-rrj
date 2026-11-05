@extends('layouts.app')
@section('titulo', 'Cola de cocina')
@section('atras', route('panel'))
@section('contenido')
<p class="ayuda">Orden de llegada: el más antiguo arriba. Se actualiza solo cada 30 segundos.</p>
@forelse ($pedidos as $p)
    <a class="pedido-card pedido-card--{{ $p->estado }}" href="{{ route('cocina.detalle', $p) }}">
        <div class="fila"><strong>N° {{ $p->id }}</strong><span>{{ $p->fecha_hora_pedido->format('H:i') }} · hace {{ max(0, (int) $p->fecha_hora_pedido->diffInMinutes(now())) }} min</span></div>
        <div>{{ $p->entrega_texto }}{{ $p->tipo_entrega === 'delivery' ? ' · ' . $p->canal_texto : '' }}</div>
        <div>{{ $p->detalles->map(fn ($d) => ($d->cantidad > 1 ? $d->cantidad . ' ' : '') . $d->producto->nombre_corto . ($d->pura_papa ? ' (pura papa)' : ''))->implode(', ') }}</div>
        <strong>Estado: {{ $p->estado_texto }}</strong>
    </a>
@empty
    <div class="tarjeta"><p>No hay pedidos en la cola.</p></div>
@endforelse
@endsection
@push('scripts')
<script>setTimeout(function () { location.reload(); }, 30000);</script>
@endpush

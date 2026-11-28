@extends('layouts.app')
@section('titulo', 'Horas de mayor demanda')
@section('web')
@include('partials.cabecera', ['titulo' => 'Horas de mayor demanda', 'dibujo' => 'reloj'])
@include('reportes._rango', ['ruta' => 'reportes.horas'])

<h2 class="subtitulo">Pedidos por hora (rango {{ $desde->format('d/m') }} al {{ $hasta->format('d/m') }})</h2>

@php($franja = fn (int $h) => sprintf('%02d:00 a %02d:00', $h, ($h + 1) % 24))
@if ($horas->isEmpty())
    <div class="tarjeta tarjeta--angosta vacio"><img src="{{ dibujo('olla') }}" alt="">No hay pedidos en ese rango de fechas.</div>
@else
    <div class="barras">
        @foreach ($horas as $h => $n)
            <div class="barras__col">
                <strong>{{ $n }}</strong>
                <div class="barras__barra{{ $n === $maximo ? ' barras__barra--pico' : '' }}" style="height: {{ round($n / $maximo * 150) }}px"></div>
                <span>{{ sprintf('%02d:00', $h) }}</span>
            </div>
        @endforeach
    </div>
    <div class="tarjeta destacado">
        <img src="{{ dibujo('reloj') }}" alt="">
        <strong>
            Hora de mayor demanda: {{ $picos->map($franja)->implode(' y ') }}
            con {{ $maximo }} {{ $maximo === 1 ? 'pedido' : 'pedidos' }}{{ $picos->count() > 1 ? ' cada una' : '' }}
        </strong>
    </div>
@endif
@endsection

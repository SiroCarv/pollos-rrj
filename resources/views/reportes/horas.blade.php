@extends('layouts.app')
@section('titulo', 'Horas de mayor demanda')
@section('web')
<h1>Horas de mayor demanda</h1>
<form class="filtros" method="GET" action="{{ route('reportes.horas') }}">
    <label class="campo-etq">Desde <input class="campo" type="date" name="desde" value="{{ $desde }}"></label>
    <label class="campo-etq">Hasta <input class="campo" type="date" name="hasta" value="{{ $hasta }}"></label>
    <button class="boton" type="submit">Consultar</button>
</form>

<h2 class="subtitulo">Pedidos por hora (rango {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m') }} al {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m') }})</h2>
@if ($horas)
    <div class="barras">
        @foreach ($horas as $h => $n)
            <div class="barras__col">
                <span class="barras__valor">{{ $n }}</span>
                <div class="barras__barra{{ $h === $mayor ? ' barras__barra--mayor' : '' }}" style="height: {{ round($n / $max * 200) }}px" role="img" aria-label="{{ sprintf('%02d:00', $h) }}: {{ $n }} pedidos"></div>
                <span>{{ sprintf('%02d:00', $h) }}</span>
            </div>
        @endforeach
    </div>
    <div class="tarjeta"><strong>Hora de mayor demanda: {{ sprintf('%02d:00', $mayor) }} a {{ sprintf('%02d:00', ($mayor + 1) % 24) }} con {{ $horas[$mayor] }} pedidos</strong></div>
@else
    <div class="tarjeta"><p>No hay pedidos en el rango elegido.</p></div>
@endif
@endsection

@extends('layouts.app')
@section('titulo', 'Platos más vendidos')
@section('web')
<h1>Platos más vendidos</h1>
<form class="filtros" method="GET" action="{{ route('reportes.platos') }}">
    <label class="campo-etq">Desde <input class="campo" type="date" name="desde" value="{{ $desde }}"></label>
    <label class="campo-etq">Hasta <input class="campo" type="date" name="hasta" value="{{ $hasta }}"></label>
    <button class="boton" type="submit">Consultar</button>
</form>

<table class="tabla">
    <thead><tr><th>Fecha de trabajo</th><th>Pollo</th><th>Salchipapa</th><th>Hamburguesa</th><th>Total</th></tr></thead>
    <tbody>
    @foreach ($filas as $fecha => $f)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}</td><td>{{ $f['Pollo'] }}</td><td>{{ $f['Salchipapa'] }}</td><td>{{ $f['Hamburguesa'] }}</td><td>{{ array_sum($f) }}</td></tr>
    @endforeach
        <tr class="tabla__total"><td>Total del rango</td><td>{{ $totales['Pollo'] }}</td><td>{{ $totales['Salchipapa'] }}</td><td>{{ $totales['Hamburguesa'] }}</td><td>{{ array_sum($totales) }}</td></tr>
    </tbody>
</table>

@php $maximo = max(1, max($totales)); @endphp
<h2 class="subtitulo">Total por producto en el rango</h2>
<div class="barras">
    @foreach ($totales as $nombre => $n)
        <div class="barras__col">
            <span class="barras__valor">{{ $n }}</span>
            <div class="barras__barra" style="height: {{ round($n / $maximo * 160) }}px" role="img" aria-label="{{ $nombre }}: {{ $n }}"></div>
            <span>{{ $nombre }}</span>
        </div>
    @endforeach
</div>
@endsection

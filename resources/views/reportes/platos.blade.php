@extends('layouts.app')
@section('titulo', 'Platos más vendidos')
@section('web')
@include('partials.cabecera', ['titulo' => 'Platos más vendidos', 'dibujo' => 'grafico'])
@include('reportes._rango', ['ruta' => 'reportes.platos'])

<div class="tabla-ancha">
    <table class="tabla tabla--numeros">
        <thead>
            <tr>
                <th>Fecha de trabajo</th>
                @foreach ($categorias as $c)
                    <th>{{ $c }}</th>
                @endforeach
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($dias as $fecha => $cantidades)
                <tr>
                    @php($texto = \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') . ($fecha === $hoy ? ' (hoy)' : ''))
                    <td>@if (auth()->user()->tieneRol(\App\Models\Rol::PROPIETARIA))<a href="{{ route('historial.index', ['desde' => $fecha, 'hasta' => $fecha]) }}" title="Ver los pedidos de este día">{{ $texto }}</a>@else{{ $texto }}@endif</td>
                    @foreach ($categorias as $c)
                        <td>{{ $cantidades[$c] }}</td>
                    @endforeach
                    <td><strong>{{ array_sum($cantidades) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>Total del rango</th>
                @foreach ($categorias as $c)
                    <th>{{ $totales[$c] }}</th>
                @endforeach
                <th>{{ array_sum($totales) }}</th>
            </tr>
        </tfoot>
    </table>
</div>

<h2 class="subtitulo">Total por producto en el rango</h2>
@php($mayor = max(1, max($totales)))
<div class="barras barras--platos">
    @foreach ($totales as $c => $n)
        <div class="barras__col">
            <strong>{{ $n }}</strong>
            <div class="barras__barra" style="height: {{ round($n / $mayor * 150) }}px"></div>
            <img src="{{ dibujo(mb_strtolower($c) === 'salchipapa' ? 'papas' : mb_strtolower($c)) }}" alt="">
            <span>{{ $c }}</span>
        </div>
    @endforeach
</div>
@endsection

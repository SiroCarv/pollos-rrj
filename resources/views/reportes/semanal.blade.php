@extends('layouts.app')
@section('titulo', 'Reporte semanal')
@section('web')
@include('partials.cabecera', ['titulo' => 'Reporte semanal', 'dibujo' => 'grafico'])

<form method="GET" action="{{ route('reportes.semanal') }}" class="rango">
    <label class="campo-etq">Semana
        <select class="campo" name="semana">
            @foreach ($semanas as $lunes => $texto)
                <option value="{{ $lunes }}" @selected($lunes === $elegida)>{{ $texto }}</option>
            @endforeach
        </select>
    </label>
    <button class="boton" type="submit">Consultar</button>
</form>

@php
    $columnas = ['ventas', 'efectivo', 'qr', 'delivery', 'compras'];
    $nombres = [1 => 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
@endphp
@if ($dias->isEmpty())
    <div class="tarjeta tarjeta--angosta vacio"><img src="{{ dibujo('olla') }}" alt="">No hay ventas ni compras en esa semana.</div>
@else
    <div class="tabla-ancha">
        <table class="tabla tabla--numeros">
            <thead>
                <tr><th>Fecha de trabajo</th><th>Ventas totales</th><th>Efectivo</th><th>QR</th><th>Delivery</th><th>Compras de bebidas</th></tr>
            </thead>
            <tbody>
                @foreach ($dias as $fecha => $dia)
                    @php($f = \Illuminate\Support\Carbon::parse($fecha))
                    <tr>
                        @php($texto = $nombres[$f->isoWeekday()] . ' ' . $f->format('d/m/Y') . ($fecha === $hoy ? ' (hoy)' : ''))
                        <td>@if (auth()->user()->tieneRol(\App\Models\Rol::PROPIETARIA))<a href="{{ route('historial.index', ['desde' => $fecha, 'hasta' => $fecha]) }}" title="Ver los pedidos de este día">{{ $texto }}</a>@else{{ $texto }}@endif</td>
                        @foreach ($columnas as $c)
                            <td>Bs {{ dinero($dia[$c]) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>Total de la semana</th>
                    @foreach ($columnas as $c)
                        <th>Bs {{ dinero($total[$c]) }}</th>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
@endif
<p class="ayuda">Solo aparecen las fechas con ventas o compras. Las ventas incluyen el delivery.</p>
@endsection

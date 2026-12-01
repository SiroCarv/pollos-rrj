@extends('layouts.app')
@section('titulo', 'Historial de cajas')
@section('web')
@include('partials.cabecera', ['titulo' => 'Historial de cajas', 'dibujo' => 'caja'])

<form method="GET" action="{{ route('cajas.index') }}" class="rango">
    <label class="campo-etq">Registros por página
        <select class="campo" name="por" onchange="this.form.submit()">
            @foreach ($opciones as $n)
                <option value="{{ $n }}" @selected($n === $porPagina)>{{ $n }}</option>
            @endforeach
        </select>
    </label>
    <label class="campo-etq">Buscar
        <input class="campo" type="search" name="buscar" value="{{ $buscar }}" maxlength="50" placeholder="N°, usuario, estado o dd/mm">
    </label>
    <button class="boton" type="submit">Buscar</button>
    @if ($buscar !== '')
        <a class="boton boton--claro" href="{{ route('cajas.index', ['por' => $porPagina]) }}">Ver todas</a>
    @endif
</form>

@php($fecha = fn ($f) => $f ? $f->format('d/m H:i') : '—')
@if ($cajas->isEmpty())
    <div class="tarjeta tarjeta--angosta vacio"><img src="{{ dibujo('caja') }}" alt="">{{ $buscar !== '' ? 'Ninguna caja coincide con la búsqueda.' : 'Todavía no se abrió ninguna caja.' }}</div>
@else
    <div class="tabla-ancha">
        <table class="tabla">
            <thead>
                <tr><th>N°</th><th>Usuario</th><th>Estado</th><th>Apertura</th><th>Cierre</th><th>Ing. efectivo</th><th>Ing. QR</th><th>Saldo neto</th><th><span class="solo-lector">Arqueo</span></th></tr>
            </thead>
            <tbody>
                @foreach ($cajas as $c)
                    <tr>
                        <td>{{ $c->id }}</td>
                        <td>{{ $c->usuario?->usuario }}</td>
                        <td>{{ $c->estado === 'abierta' ? 'Abierta' : 'Cerrada' }}</td>
                        <td>{{ $fecha($c->fecha_hora_apertura) }}</td>
                        <td>{{ $fecha($c->fecha_hora_cierre) }}</td>
                        <td>Bs {{ dinero($c->total_efectivo_sistema) }}</td>
                        <td>Bs {{ dinero($c->total_qr_sistema) }}</td>
                        <td>Bs {{ dinero($c->saldo_neto) }}</td>
                        <td class="acciones">
                            @if ($c->estado === 'cerrada')
                                <a href="{{ route('cajas.arqueo', $c) }}" target="_blank" rel="noopener">Imprimir arqueo</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="paginas">
        <span>Mostrando {{ $cajas->count() }} de {{ $cajas->total() }} cajas · Página {{ $cajas->currentPage() }} de {{ $cajas->lastPage() }}</span>
        <span class="botones">
            @if ($cajas->onFirstPage())
                <button class="boton boton--claro" type="button" disabled>Anterior</button>
            @else
                <a class="boton boton--claro" href="{{ $cajas->previousPageUrl() }}">Anterior</a>
            @endif
            @if ($cajas->hasMorePages())
                <a class="boton boton--claro" href="{{ $cajas->nextPageUrl() }}">Siguiente</a>
            @else
                <button class="boton boton--claro" type="button" disabled>Siguiente</button>
            @endif
        </span>
    </div>
@endif
<p class="ayuda">Saldo neto = saldo inicial + ingresos (ventas en efectivo y por QR).</p>
@endsection

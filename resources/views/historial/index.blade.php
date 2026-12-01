@extends('layouts.app')
@section('titulo', 'Historial de pedidos')
@section('web')
@include('partials.cabecera', ['titulo' => 'Historial de pedidos', 'dibujo' => 'pedido'])

<form method="GET" action="{{ route('historial.index') }}" class="rango">
    <label class="campo-etq">Desde
        <input class="campo" type="date" name="desde" value="{{ $filtros['desde'] }}" required>
    </label>
    <label class="campo-etq">Hasta
        <input class="campo" type="date" name="hasta" value="{{ $filtros['hasta'] }}" required>
    </label>
    <label class="campo-etq">Canal
        <select class="campo" name="canal">
            <option value="">Todos</option>
            @foreach (\App\Models\Pedido::CANALES as $valor => $texto)
                <option value="{{ $valor }}" @selected($filtros['canal'] === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </label>
    <label class="campo-etq">Método de pago
        <select class="campo" name="metodo">
            <option value="">Todos</option>
            @foreach (\App\Models\Pedido::METODOS as $valor => $texto)
                <option value="{{ $valor }}" @selected($filtros['metodo'] === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </label>
    <button class="boton" type="submit">Buscar</button>
    <a class="boton boton--claro" href="{{ route('historial.index') }}">Limpiar</a>
</form>

<div class="resumen">
    <div class="resumen__dato"><small>Pedidos vendidos</small><strong>{{ $resumen->pedidos }}</strong></div>
    <div class="resumen__dato"><small>Total vendido</small><strong>Bs {{ dinero($resumen->total) }}</strong></div>
    <div class="resumen__dato"><small>En efectivo</small><strong>Bs {{ dinero($resumen->efectivo) }}</strong></div>
    <div class="resumen__dato"><small>Por QR</small><strong>Bs {{ dinero($resumen->qr) }}</strong></div>
</div>
<p class="ayuda">Los montos incluyen el delivery. Los pedidos anulados se listan, pero no suman.</p>

@if ($pedidos->isEmpty())
    <p class="aviso aviso--info">No hay pedidos con esos filtros.</p>
@else
    <div class="tabla-ancha">
        <table class="tabla">
            <thead>
                <tr><th>N°</th><th>Fecha trab.</th><th>Hora</th><th>Canal</th><th>Entrega</th><th>Pago</th><th>Total</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($pedidos as $p)
                    <tr>
                        <td>{{ $p->id }}</td>
                        <td>{{ $p->fecha_trabajo->format('d/m/Y') }}</td>
                        <td>{{ $p->fecha_hora_pedido->format('H:i') }}</td>
                        <td>{{ $p->canal_texto }}</td>
                        <td>{{ $p->entrega_texto }}</td>
                        <td>{{ \App\Models\Pedido::METODOS[$p->metodo_pago] ?? '—' }}</td>
                        <td>Bs {{ dinero($p->total) }}</td>
                        <td>{{ $p->estado_texto }}</td>
                        <td class="acciones"><a href="{{ route('historial.mostrar', ['pedido' => $p->id] + request()->only(['desde', 'hasta', 'canal', 'metodo', 'page'])) }}">Ver detalle</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="paginas">
        <span>Mostrando {{ $pedidos->count() }} de {{ $pedidos->total() }} pedidos · Página {{ $pedidos->currentPage() }} de {{ $pedidos->lastPage() }}</span>
        <span class="botones">
            @if ($pedidos->onFirstPage())
                <button class="boton boton--claro" type="button" disabled>Anterior</button>
            @else
                <a class="boton boton--claro" href="{{ $pedidos->previousPageUrl() }}">Anterior</a>
            @endif
            @if ($pedidos->hasMorePages())
                <a class="boton boton--claro" href="{{ $pedidos->nextPageUrl() }}">Siguiente</a>
            @else
                <button class="boton boton--claro" type="button" disabled>Siguiente</button>
            @endif
        </span>
    </div>
@endif
@endsection

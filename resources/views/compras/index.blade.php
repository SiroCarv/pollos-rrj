@extends('layouts.app')
@section('titulo', 'Compras de bebidas')
@section('web')
<h1>Compras de bebidas</h1>
<div class="dos-col">
    <form class="tarjeta" method="POST" action="{{ route('compras.guardar') }}">
        @csrf
        <h2 class="subtitulo">Registrar compra</h2>
        <label class="campo-etq">Proveedor
            <select class="campo" name="proveedor_id" required>
                @foreach ($proveedores as $p)<option value="{{ $p->id }}" {{ old('proveedor_id') == $p->id ? 'selected' : '' }}>{{ $p->nombre }}</option>@endforeach
            </select>
        </label>
        <label class="campo-etq">Producto
            <input class="campo" list="bebidas" name="producto_descripcion" maxlength="150" value="{{ old('producto_descripcion') }}" required>
            <datalist id="bebidas">@foreach ($sugeridos as $s)<option value="{{ $s }}">@endforeach</datalist>
        </label>
        <label class="campo-etq">Cantidad
            <input class="campo" type="number" name="cantidad" min="1" value="{{ old('cantidad') }}" required>
        </label>
        <label class="campo-etq">Monto (Bs)
            <input class="campo" type="number" name="total" min="0.5" step="0.5" value="{{ old('total') }}" required inputmode="decimal">
        </label>
        <label class="campo-etq">Fecha de trabajo
            <input class="campo" type="date" name="fecha_trabajo" max="{{ now()->toDateString() }}" value="{{ old('fecha_trabajo', $hoy->toDateString()) }}" required>
        </label>
        <button class="boton boton--bloque" type="submit">Guardar compra</button>
    </form>

    <div>
        <h2 class="subtitulo">Compras recientes</h2>
        <table class="tabla">
            <thead><tr><th>Fecha trab.</th><th>Producto</th><th>Cant.</th><th>Monto</th></tr></thead>
            <tbody>
            @forelse ($compras as $c)
                <tr><td>{{ $c->fecha_trabajo->format('d/m/Y') }}</td><td>{{ $c->producto_descripcion }}</td><td>{{ $c->cantidad }}</td><td>Bs {{ dinero($c->total) }}</td></tr>
            @empty
                <tr><td colspan="4">Todavía no hay compras registradas.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="fila fila--total"><span>Total de compras del {{ $hoy->format('d/m/Y') }}</span><strong>Bs {{ dinero($totalHoy) }}</strong></p>
    </div>
</div>
@endsection

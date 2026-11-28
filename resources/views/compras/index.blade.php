@extends('layouts.app')
@section('titulo', 'Compras de bebidas')
@section('web')
@include('partials.cabecera', ['titulo' => 'Compras de bebidas', 'dibujo' => 'botella'])

<div class="dos-col">
    <form method="POST" action="{{ route('compras.guardar') }}" class="tarjeta">
        @csrf
        <h2>Registrar compra</h2>
        <label class="campo-etq">Proveedor
            <input class="campo" name="proveedor" list="proveedores" maxlength="100" required value="{{ old('proveedor', $proveedorActual) }}">
        </label>
        <datalist id="proveedores">
            @foreach ($proveedores as $p)
                <option value="{{ $p }}"></option>
            @endforeach
        </datalist>
        <label class="campo-etq">Producto
            <input class="campo" name="producto" list="productos" maxlength="150" required value="{{ old('producto') }}" placeholder="Ej. Coca-Cola 2 L">
        </label>
        <datalist id="productos">
            @foreach ($productos as $p)
                <option value="{{ $p }}"></option>
            @endforeach
        </datalist>
        <label class="campo-etq">Cantidad
            <input class="campo" name="cantidad" type="number" inputmode="numeric" min="1" max="100000" step="1" required value="{{ old('cantidad') }}">
        </label>
        <label class="campo-etq">Monto (Bs)
            <input class="campo" name="monto" type="number" inputmode="decimal" min="0.01" max="999999" step="0.01" required value="{{ old('monto') }}">
        </label>
        <label class="campo-etq">Fecha de trabajo
            <input class="campo campo--fijo" value="{{ $fechaTrabajo->format('d/m/Y') }}" disabled>
        </label>
        <p class="ayuda">La asigna el sistema.</p>
        <button class="boton boton--bloque" type="submit">Guardar compra</button>
    </form>

    <section>
        <h2 class="subtitulo">Compras recientes</h2>
        <div class="tabla-ancha">
            <table class="tabla">
                <thead>
                    <tr><th>Fecha trab.</th><th>Producto</th><th>Cant.</th><th>Monto</th></tr>
                </thead>
                <tbody>
                    @forelse ($compras as $c)
                        <tr>
                            <td>{{ $c->fecha_trabajo->format('d/m/Y') }}</td>
                            <td>{{ $c->producto_descripcion }}</td>
                            <td>{{ $c->cantidad }}</td>
                            <td>Bs {{ dinero($c->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="vacio"><img src="{{ dibujo('gaseosa') }}" alt="">Todavía no hay compras anotadas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="fila fila--total">
            <strong>Total de compras del {{ $fechaTrabajo->format('d/m/Y') }}</strong>
            <strong>Bs {{ dinero($totalDelDia) }}</strong>
        </div>
    </section>
</div>
@endsection

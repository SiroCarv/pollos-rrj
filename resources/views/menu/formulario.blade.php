@extends('layouts.app')
@php($existe = $producto->exists)
@section('titulo', $existe ? 'Editar ítem del menú' : 'Nuevo ítem del menú')
@section('web')
@include('partials.cabecera', ['titulo' => $existe ? 'Editar ítem del menú' : 'Nuevo ítem del menú', 'dibujo' => 'pollo'])
<a class="enlace-volver" href="{{ route('menu.index') }}">&lsaquo; Volver a menú y tarifas</a>

<form class="tarjeta tarjeta--angosta" method="POST" action="{{ $existe ? route('menu.actualizar', $producto) : route('menu.guardar') }}" novalidate>
    @csrf
    @if ($existe) @method('PUT') @endif

    @if ($esRecargo)
        <h2>{{ $producto->nombre }}</h2>
        <p class="ayuda">Es un recargo que el sistema suma a cada presa: solo se cambia su precio.</p>
    @else
        <label class="campo-etq">Nombre
            <input class="campo" type="text" name="nombre" maxlength="80" value="{{ old('nombre', $producto->nombre) }}" required autofocus>
        </label>
        <p class="ayuda">No puede quedar vacío ni repetirse</p>

        <label class="campo-etq">Categoría
            <select class="campo" name="categoria_id" required>
                <option value="">Seleccione una categoría</option>
                @foreach ($categorias as $c)
                    <option value="{{ $c->id }}" @selected((string) old('categoria_id', $producto->categoria_id) === (string) $c->id)>{{ $c->nombre }}</option>
                @endforeach
            </select>
        </label>
    @endif

    <label class="campo-etq">Precio (Bs)
        <input class="campo" type="number" name="precio" min="0.5" step="0.5" inputmode="decimal" value="{{ old('precio', $producto->precio !== null ? dinero($producto->precio) : '') }}" required>
    </label>
    <p class="ayuda">Debe ser mayor que cero</p>

    @unless ($esRecargo)
        <label class="campo-check">
            <input type="checkbox" name="disponible" value="1" @checked(old('_token') ? old('disponible') : $producto->disponible)>
            Activo en el menú
        </label>
    @endunless

    <div class="botones">
        <a class="boton boton--claro" href="{{ route('menu.index') }}">Cancelar</a>
        <button class="boton" type="submit">{{ $existe ? 'Guardar cambios' : 'Guardar ítem' }}</button>
    </div>
</form>
@endsection

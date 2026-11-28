@extends('layouts.app')
@php($existe = $zona->exists)
@section('titulo', $existe ? 'Editar zona de delivery' : 'Nueva zona de delivery')
@section('web')
@include('partials.cabecera', ['titulo' => $existe ? 'Editar zona de delivery' : 'Nueva zona de delivery', 'dibujo' => 'moto'])
<a class="enlace-volver" href="{{ route('zonas.index') }}">&lsaquo; Volver a zonas de delivery</a>

<form class="tarjeta tarjeta--angosta" method="POST" action="{{ $existe ? route('zonas.actualizar', $zona) : route('zonas.guardar') }}" novalidate>
    @csrf
    @if ($existe) @method('PUT') @endif

    <label class="campo-etq">Nombre del barrio
        <input class="campo" type="text" name="nombre" maxlength="50" value="{{ old('nombre', $zona->nombre) }}" required autofocus>
    </label>
    <p class="ayuda">No puede quedar vacío ni repetirse</p>

    <label class="campo-etq">Tarifa de la moto (Bs)
        <input class="campo" type="number" name="tarifa_base" min="0.5" step="0.5" inputmode="decimal" value="{{ old('tarifa_base', $zona->tarifa_base !== null ? dinero($zona->tarifa_base) : '') }}" required>
    </label>

    <label class="campo-etq">Recargo por lluvia (Bs)
        <input class="campo" type="number" name="recargo_lluvia" min="0" step="0.5" inputmode="decimal" value="{{ old('recargo_lluvia', dinero($zona->recargo_lluvia ?? 1)) }}">
    </label>
    <p class="ayuda">Se suma a la tarifa cuando la cajera activa «Lluvia» (normalmente Bs 1 o Bs 2).</p>

    <label class="campo-check">
        <input type="checkbox" name="activo" value="1" {{ old('activo', $existe ? $zona->activo : true) ? 'checked' : '' }}>
        Zona activa (aparece al registrar pedidos)
    </label>

    <div class="botones">
        <a class="boton boton--claro" href="{{ route('zonas.index') }}">Cancelar</a>
        <button class="boton" type="submit">Guardar zona</button>
    </div>
</form>
@endsection

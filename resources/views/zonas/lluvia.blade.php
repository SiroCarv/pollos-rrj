@extends('layouts.app')
@section('titulo', 'Recargo por lluvia')
@section('web')
@include('partials.cabecera', ['titulo' => 'Recargo por lluvia', 'dibujo' => 'moto'])
<a class="enlace-volver" href="{{ route('menu.index') }}">&lsaquo; Volver a menú y tarifas</a>

<form class="tarjeta tarjeta--angosta" method="POST" action="{{ route('zonas.lluvia.guardar') }}" novalidate>
    @csrf
    @method('PUT')
    <label class="campo-etq">Recargo por lluvia (Bs)
        <input class="campo" type="number" name="recargo_lluvia" min="0" step="0.5" inputmode="decimal" required autofocus
               value="{{ old('recargo_lluvia', $recargos->count() === 1 ? dinero($recargos->first()) : '') }}">
    </label>
    <p class="ayuda">Se aplica a todas las zonas y solo a los pedidos nuevos.</p>
    <div class="botones">
        <a class="boton boton--claro" href="{{ route('menu.index') }}">Cancelar</a>
        <button class="boton" type="submit">Guardar recargo</button>
    </div>
</form>
@endsection

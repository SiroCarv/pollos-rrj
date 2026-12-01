@extends('layouts.app')
@section('titulo', 'Nuevo usuario')
@section('web')
@include('partials.cabecera', ['titulo' => 'Nuevo usuario', 'dibujo' => 'llave'])
<a class="enlace-volver" href="{{ route('usuarios.index') }}">&lsaquo; Volver a usuarios y roles</a>

<form class="tarjeta tarjeta--angosta" method="POST" action="{{ route('usuarios.guardar') }}" novalidate>
    @csrf
    <label class="campo-etq">Nombre completo
        <input class="campo" type="text" name="nombre_completo" maxlength="100" value="{{ old('nombre_completo') }}" required autofocus autocomplete="off">
    </label>
    <label class="campo-etq">Usuario
        <input class="campo" type="text" name="usuario" maxlength="50" value="{{ old('usuario') }}" required autocomplete="off" autocapitalize="none" spellcheck="false">
    </label>
    <label class="campo-etq">Correo
        <input class="campo" type="email" name="email" maxlength="100" value="{{ old('email') }}" required autocomplete="off" autocapitalize="none" spellcheck="false">
    </label>
    <label class="campo-etq">Contraseña
        <input class="campo" type="password" name="password" maxlength="255" required autocomplete="new-password">
    </label>
    <p class="ayuda">Mínimo 8 caracteres</p>
    <label class="campo-etq">Repetir contraseña
        <input class="campo" type="password" name="password_confirmation" maxlength="255" required autocomplete="new-password">
    </label>

    <fieldset class="opciones">
        <legend>Roles (uno o varios)</legend>
        @foreach ($roles as $r)
            <label class="campo-check">
                <input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked(in_array((string) $r->id, array_map('strval', (array) old('roles', [])), true))>
                {{ $r->nombre }}
            </label>
        @endforeach
    </fieldset>

    <div class="botones">
        <a class="boton boton--claro" href="{{ route('usuarios.index') }}">Cancelar</a>
        <button class="boton" type="submit">Crear usuario</button>
    </div>
</form>
@endsection

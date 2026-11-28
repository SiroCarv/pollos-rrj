@extends('layouts.acceso')
@section('titulo', 'Nueva contraseña')
@section('dibujo', 'candado')
@section('tarjeta')
<form method="POST" action="{{ route('password.guardar', $token) }}" novalidate>
    @csrf
    <div class="login-head"><h1>Elige una nueva <span>contraseña</span></h1></div>

    <label class="field"><span>Nueva contraseña</span>
        <input name="password" type="password" maxlength="255" required autofocus autocomplete="new-password">
    </label>
    <label class="field"><span>Repetir nueva contraseña</span>
        <input name="password_confirmation" type="password" maxlength="255" required autocomplete="new-password">
    </label>
    <p class="nota">Mínimo 8 caracteres.</p>

    <p class="err" role="alert">{{ $errors->first() }}</p>
    <button class="btn primary block" type="submit">Guardar contraseña</button>
    <a class="enlace" href="{{ route('recuperar') }}">Pedir otro enlace</a>
</form>
@endsection

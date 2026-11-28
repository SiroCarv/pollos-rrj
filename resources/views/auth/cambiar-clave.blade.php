@extends('layouts.acceso')
@section('titulo', 'Nueva contraseña')
@section('dibujo', 'candado')
@section('tarjeta')
<form method="POST" action="{{ route('clave.guardar') }}" novalidate>
    @csrf
    <div class="login-head"><h1>Nueva <span>contraseña</span></h1></div>
    <p class="lema">Entraste con una contraseña temporal. Elige una nueva para continuar.</p>

    <label class="field"><span>Contraseña temporal</span>
        <input name="password_actual" type="password" maxlength="255" required autofocus autocomplete="current-password">
    </label>
    <label class="field"><span>Nueva contraseña</span>
        <input name="password" type="password" maxlength="255" required autocomplete="new-password">
    </label>
    <label class="field"><span>Repetir nueva contraseña</span>
        <input name="password_confirmation" type="password" maxlength="255" required autocomplete="new-password">
    </label>
    <p class="nota">Mínimo 8 caracteres.</p>

    <p class="err" role="alert">{{ $errors->first() }}</p>
    <button class="btn primary block" type="submit">Guardar y entrar</button>
</form>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button class="enlace enlace--boton" type="submit">Cerrar sesión</button>
</form>
@endsection

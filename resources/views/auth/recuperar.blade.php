@extends('layouts.acceso')
@section('titulo', 'Recuperar contraseña')
@section('dibujo', 'llave')
@section('tarjeta')
<form method="POST" action="{{ route('recuperar.pedir') }}" novalidate>
    @csrf
    <div class="login-head"><h1>Recuperar <span>contraseña</span></h1></div>
    <p class="lema">Escribe tu usuario para pedir una nueva.</p>

    <label class="field"><span>Usuario</span>
        <input name="usuario" type="text" maxlength="50" required autofocus autocomplete="username"
               autocapitalize="none" spellcheck="false" value="{{ old('usuario') }}">
    </label>

    <p class="nota">Te enviaremos un enlace a tu correo registrado para elegir una contraseña nueva.</p>
    <p class="nota">Si tu cuenta no tiene correo, la propietaria recibirá tu solicitud y te dará una contraseña temporal.</p>

    <p class="err" role="alert">{{ $errors->first() }}</p>
    <button class="btn primary block" type="submit">Continuar</button>
    <a class="enlace" href="{{ route('login') }}">Volver a iniciar sesión</a>
</form>
@endsection

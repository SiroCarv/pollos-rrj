@extends('layouts.acceso')
@section('titulo', 'Revisa tu correo')
@section('dibujo', 'sobre')
@section('tarjeta')
<div class="login-head"><h1>Revisa tu <span>correo</span></h1></div>
<p class="lema">Enviamos un enlace a <strong>{{ $correo }}</strong>. Sirve una sola vez y vence en 60 minutos.</p>
<a class="btn primary block" href="{{ route('login') }}">Volver a iniciar sesión</a>
<form method="POST" action="{{ route('recuperar.pedir') }}">
    @csrf
    <input type="hidden" name="usuario" value="{{ $usuario }}">
    <button class="enlace enlace--boton" type="submit">Enviar otro enlace</button>
</form>
@endsection

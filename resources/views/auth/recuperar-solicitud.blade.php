@extends('layouts.acceso')
@section('titulo', 'Solicitud enviada')
@section('dibujo', 'listo')
@section('tarjeta')
<div class="login-head"><h1>Solicitud <span>enviada</span></h1></div>
<p class="lema">La propietaria la recibió. Te dará una contraseña temporal; al ingresar con ella elegirás una nueva.</p>
<a class="btn primary block" href="{{ route('login') }}">Volver a iniciar sesión</a>
@endsection

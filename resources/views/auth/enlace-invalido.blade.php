@extends('layouts.acceso')
@section('titulo', 'Enlace no válido')
@section('dibujo', 'reloj')
@section('tarjeta')
<div class="login-head"><h1>Este enlace <span>ya no sirve</span></h1></div>
<p class="lema">Venció o ya se usó. Pide uno nuevo: sirve una sola vez y vence en 60 minutos.</p>
<a class="btn primary block" href="{{ route('recuperar') }}">Pedir otro enlace</a>
<a class="enlace" href="{{ route('login') }}">Volver a iniciar sesión</a>
@endsection

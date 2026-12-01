@extends('layouts.app')
@section('titulo', 'Panel principal')
@section('web')
    <div class="saludo">
        <div>
            <h1>Hola, {{ explode(' ', trim($usuario->nombre_completo))[0] }}</h1>
            <p>Fecha de trabajo: {{ \App\Services\Jornada::fechaTrabajo()->format('d/m/Y') }} · Estos son los módulos disponibles para tu rol.</p>
        </div>
        <div class="saludo__dibujos" aria-hidden="true">
            <img src="{{ dibujo('papas') }}" alt="">
            <img src="{{ dibujo('pollo') }}" alt="">
            <img src="{{ dibujo('gaseosa') }}" alt="">
        </div>
    </div>

    @if ($soloApp)
        <div class="tarjeta vacio">
            <img src="{{ dibujo('olla') }}" alt="">
            <h2>Tu trabajo está en la app móvil</h2>
            <p>El panel web es para la caja y la administración. Con tu usuario ingresa a la app <strong>Pollos RR&amp;J</strong> en el celular para {{ $enCocina ? 'ver la cola de cocina' : 'trabajar' }}.</p>
        </div>
    @elseif (! $roles->contains('Propietaria') && auth()->user()->puede('pedidos', 'cocina'))
        <p class="ayuda">Los pedidos, el cobro, la cocina y el cierre de caja se hacen desde la app en el celular.</p>
    @endif

    <div class="modulos">
        @foreach ($modulos as $m)
            <a class="modulo" href="{{ route($m['ruta']) }}">
                <span>
                    <h2>{{ $m['titulo'] }}</h2>
                    <p>{{ $m['detalle'] }}</p>
                    <span class="modulo__abrir">Abrir &rsaquo;</span>
                </span>
                <img src="{{ dibujo($m['dibujo']) }}" alt="">
            </a>
        @endforeach
    </div>
@endsection

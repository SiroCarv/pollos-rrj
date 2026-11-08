@extends('layouts.app')
@section('titulo', 'Panel principal')
@section('web')
    <h1>Hola, {{ explode(' ', trim($usuario->nombre_completo))[0] }}</h1>
    <p class="panel__sub">Fecha de trabajo: {{ \App\Services\Jornada::fechaTrabajo()->format('d/m/Y') }} · Estos son los módulos disponibles para tu rol.</p>

    @if ($soloApp)
        <div class="tarjeta">
            <h2>Tu trabajo está en la app móvil</h2>
            <p>El panel web es solo para la propietaria. Con tu usuario ingresa a la app <strong>Pollos RR&amp;J</strong> en el celular para {{ $roles->contains('Cocina') && ! $roles->contains('Cajera') ? 'ver la cola de cocina' : 'registrar y cobrar pedidos' }}.</p>
        </div>
    @endif

    <div class="modulos">
        @foreach ($modulos as $m)
            @if ($m['disponible'])
                <a class="modulo modulo--enlace" href="{{ route($m['ruta']) }}">
                    <h2>{{ $m['titulo'] }}</h2>
                    <p>{{ $m['detalle'] }}</p>
                    <span class="etiqueta etiqueta--ok">Disponible</span>
                </a>
            @else
                <article class="modulo modulo--pronto">
                    <h2>{{ $m['titulo'] }}</h2>
                    <p>{{ $m['detalle'] }}</p>
                    <span class="etiqueta">Próximamente</span>
                </article>
            @endif
        @endforeach
    </div>
@endsection

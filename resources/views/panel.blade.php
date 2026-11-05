@extends('layouts.app')
@section('titulo', 'Panel principal')
@section('web')
    <h1>Hola, {{ explode(' ', trim($usuario->nombre_completo))[0] }}</h1>
    <p class="panel__sub">Fecha de trabajo: {{ \App\Services\Jornada::fechaTrabajo()->format('d/m/Y') }} · Estos son los módulos disponibles para tu rol.</p>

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

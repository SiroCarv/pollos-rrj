@extends('layouts.app')
@section('titulo', 'Extras del pedido')
@section('paso', '2 de 4')
@section('atras', route('pedidos.platos'))
@section('contenido')
<form method="POST" action="{{ route('pedidos.extras') }}">
    @csrf
    @if ($pollo->isNotEmpty())
        <h2 class="subtitulo">Pura papa (solo pollo económico)</h2>
        <div class="tarjeta">
            @foreach ($pollo as $p)
                @php $max = $datos['platos'][$p->id]; @endphp
                <label class="fila fila--campo">
                    <span>{{ $p->nombre_corto }}: pura papa (+Bs {{ dinero($recargo) }} c/u)</span>
                    <input class="num" type="number" name="pura_papa[{{ $p->id }}]" min="0" max="{{ $max }}"
                           value="{{ $datos['pura_papa'][$p->id] ?? 0 }}" aria-label="Unidades de {{ $p->nombre_corto }} con pura papa (de {{ $max }})">
                    <small>de {{ $max }}</small>
                </label>
            @endforeach
        </div>
    @endif

    <h2 class="subtitulo">Porciones y salsas extra</h2>
    <div class="tarjeta">
        @foreach ($porciones as $e)
            <label class="fila fila--campo">
                <span>{{ $e->nombre }} (+Bs {{ dinero($e->precio) }})</span>
                <input class="num" type="number" name="extras[{{ $e->id }}]" min="0" max="20" value="{{ $datos['extras'][$e->id] ?? 0 }}" aria-label="Cantidad de {{ $e->nombre }}">
            </label>
        @endforeach
    </div>

    <div class="tarjeta">
        <div class="fila"><span>Platos</span><span>Bs {{ dinero($calculo['platos']) }}</span></div>
        <div class="fila"><span>Extras</span><span>Bs {{ dinero($calculo['extras']) }}</span></div>
        <div class="fila fila--total"><span>Subtotal</span><strong>Bs {{ dinero($calculo['subtotal']) }}</strong></div>
        <p class="ayuda">El subtotal se actualiza al pulsar Siguiente.</p>
    </div>

    <div class="acciones acciones--dos">
        <a class="boton boton--claro" href="{{ route('pedidos.platos') }}">Atrás</a>
        <button class="boton" type="submit">Siguiente</button>
    </div>
</form>
@endsection

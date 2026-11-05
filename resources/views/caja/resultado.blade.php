@extends('layouts.app')
@section('titulo', 'Caja · resultado')
@section('atras', route('caja.index'))
@section('contenido')
@php
    $deliveryEfectivo = (float) $jornada->total_efectivo_sistema - ($esperado - (float) $jornada->caja_inicial);
    $dif = (float) $jornada->diferencia;
@endphp
<p><strong>Fecha de trabajo: {{ $jornada->fecha_trabajo->format('d/m/Y') }}</strong></p>
<div class="tarjeta">
    <div class="fila"><span>Caja inicial</span><span>Bs {{ dinero($jornada->caja_inicial) }}</span></div>
    <div class="fila"><span>Ventas en efectivo (sin delivery)</span><span>Bs {{ dinero($esperado - (float) $jornada->caja_inicial) }}</span></div>
    <div class="fila fila--total"><span>Efectivo esperado</span><strong>Bs {{ dinero($esperado) }}</strong></div>
    <div class="fila fila--total"><span>Efectivo contado</span><strong>Bs {{ dinero($jornada->efectivo_contado) }}</strong></div>
</div>
<div class="resultado {{ $dif == 0 ? 'resultado--ok' : 'resultado--alerta' }}">
    @if ($dif == 0) CAJA CUADRADA
    @elseif ($dif < 0) FALTANTE: Bs {{ dinero(abs($dif)) }}
    @else SOBRANTE: Bs {{ dinero($dif) }}
    @endif
</div>
<div class="tarjeta">
    <strong>Cobrado por QR</strong>
    <div class="fila"><span>Total QR</span><span>Bs {{ dinero($jornada->total_qr_sistema) }}</span></div>
    <div class="fila"><span>Delivery de pedidos por QR</span><span>Bs {{ dinero($jornada->total_delivery_qr) }}</span></div>
    <p class="ayuda">Delivery QR: transferir al motoquero.</p>
</div>
<div class="acciones">
    <form method="POST" action="{{ route('caja.cerrar') }}">@csrf<button class="boton boton--bloque" type="submit">Cerrar jornada</button></form>
    <a class="boton boton--claro boton--bloque" href="{{ route('caja.index') }}">Corregir el conteo</a>
</div>
@endsection

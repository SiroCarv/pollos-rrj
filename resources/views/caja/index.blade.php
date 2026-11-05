@extends('layouts.app')
@section('titulo', $jornada ? 'Caja · conteo final' : 'Caja · abrir jornada')
@section('atras', route('panel'))
@section('contenido')
<p><strong>Fecha de trabajo: {{ $fecha->format('d/m/Y') }}</strong></p>

@if (! $jornada)
    <form method="POST" action="{{ route('caja.abrir') }}">
        @csrf
        <label class="campo-etq">Caja inicial (Bs)
            <input class="campo" type="number" name="caja_inicial" min="0" step="0.5" value="{{ old('caja_inicial') }}" inputmode="decimal" required>
        </label>
        <p class="ayuda">Efectivo con el que abre la caja. La jornada puede pasar de la medianoche (fecha de trabajo).</p>
        <div class="acciones"><button class="boton boton--bloque" type="submit">Abrir jornada</button></div>
    </form>
    @if ($ultimo)
        <div class="tarjeta">
            <strong>Última jornada cerrada: {{ $ultimo->fecha_trabajo->format('d/m/Y') }}</strong>
            <div class="fila"><span>Efectivo contado</span><span>Bs {{ dinero($ultimo->efectivo_contado) }}</span></div>
            <div class="fila"><span>Diferencia</span><span>{{ $ultimo->diferencia == 0 ? 'Caja cuadrada' : ($ultimo->diferencia < 0 ? 'Faltante Bs ' . dinero(abs($ultimo->diferencia)) : 'Sobrante Bs ' . dinero($ultimo->diferencia)) }}</span></div>
        </div>
    @endif
@else
    <p class="ayuda">Caja inicial: Bs {{ dinero($jornada->caja_inicial) }}. Toque + o − por cada denominación al terminar la atención.</p>
    <form method="POST" action="{{ route('caja.contar') }}" id="form-conteo">
        @csrf
        @foreach ($denominaciones as $d)
            <div class="conteo">
                <span class="conteo__den">Bs {{ $d }}</span>
                <button type="button" class="paso" data-den="{{ $d }}" data-delta="-1" aria-label="Quitar un billete o moneda de {{ $d }}">−</button>
                <input type="number" min="0" max="5000" name="conteo[{{ $d }}]" value="{{ old('conteo.' . $d, 0) }}" data-den="{{ $d }}" class="conteo__n" aria-label="Cantidad de Bs {{ $d }}">
                <button type="button" class="paso" data-den="{{ $d }}" data-delta="1" aria-label="Sumar un billete o moneda de {{ $d }}">+</button>
                <span class="conteo__sub" data-sub="{{ $d }}">Bs 0</span>
            </div>
        @endforeach
        <div class="fila fila--total"><span>Total contado</span><strong id="total-contado">Bs 0</strong></div>
        <label class="campo-etq">Observaciones (opcional)
            <input class="campo" type="text" name="observaciones" maxlength="255" value="{{ old('observaciones') }}">
        </label>
        <div class="acciones"><button class="boton boton--bloque" type="submit">Calcular arqueo</button></div>
    </form>
@endif
@endsection
@push('scripts')
<script>
(function () {
    var form = document.getElementById('form-conteo'); if (!form) return;
    function pintar() {
        var total = 0;
        form.querySelectorAll('.conteo__n').forEach(function (i) {
            var n = Math.max(0, parseInt(i.value, 10) || 0), den = parseInt(i.dataset.den, 10);
            total += n * den; form.querySelector('[data-sub="' + den + '"]').textContent = 'Bs ' + (n * den);
        });
        document.getElementById('total-contado').textContent = 'Bs ' + total;
    }
    form.addEventListener('click', function (e) {
        var b = e.target.closest('.paso'); if (!b) return;
        var i = form.querySelector('.conteo__n[data-den="' + b.dataset.den + '"]');
        i.value = Math.max(0, (parseInt(i.value, 10) || 0) + parseInt(b.dataset.delta, 10)); pintar();
    });
    form.addEventListener('input', pintar); pintar();
})();
</script>
@endpush

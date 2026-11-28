@extends('layouts.app')
@section('titulo', 'Caja')
@section('web')
@if ($abierta)
    @include('partials.cabecera', ['titulo' => 'Caja N° ' . $abierta->id . ' abierta', 'dibujo' => 'caja'])
    <div class="cerrada">
        <img src="{{ dibujo('listo') }}" alt="">
        <div>
            <strong>Las ventas de ahora se anotan en esta caja.</strong>
            <p>Para cerrarla, cuente el efectivo desde la app en el celular.</p>
        </div>
    </div>
    <div class="tarjeta tarjeta--angosta">
        <div class="fila"><span>Fecha de trabajo</span><strong>{{ $abierta->fecha_trabajo->format('d/m/Y') }}</strong></div>
        <div class="fila"><span>Abrió</span><strong>{{ $abierta->usuario?->nombre_completo }}</strong></div>
        <div class="fila"><span>Fecha y hora</span><strong>{{ $abierta->fecha_hora_apertura?->format('d/m/Y H:i') ?? '—' }}</strong></div>
        <div class="fila fila--total"><span>Saldo inicial</span><strong>Bs {{ dinero($abierta->caja_inicial) }}</strong></div>
    </div>
    <p class="ayuda">Solo puede haber una caja abierta a la vez.</p>
@else
    @include('partials.cabecera', ['titulo' => 'Caja · abrir', 'dibujo' => 'caja'])
    <div class="cerrada">
        <img src="{{ dibujo('luna') }}" alt="">
        <div>
            <strong>Caja cerrada: no se pueden registrar ventas hasta abrirla.</strong>
            <p>Fecha de trabajo: {{ $fechaTrabajo->format('d/m/Y') }} (antes de las 6:00 es la del día anterior)</p>
        </div>
    </div>

    <form method="POST" action="{{ route('caja.abrir') }}" class="dos-col dos-col--caja" id="apertura">
        @csrf
        <table class="tabla tabla--conteo">
            <thead>
                <tr><th>Billete o moneda</th><th>Cantidad</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($denominaciones as $d)
                    <tr>
                        <td><label for="d{{ $d }}">{{ \App\Services\Caja::etiqueta($d) }}</label></td>
                        <td><input class="num" id="d{{ $d }}" type="number" inputmode="numeric" min="0" max="5000" step="1"
                                   name="conteo[{{ $d }}]" value="{{ old('conteo.' . $d, 0) }}" data-centavos="{{ $d }}"></td>
                        <td data-subtotal="{{ $d }}">Bs 0</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="tarjeta tarjeta--saldo">
            <img src="{{ dibujo('monedas') }}" alt="">
            <span class="ayuda">Saldo inicial</span>
            <strong class="importe" id="saldo" aria-live="polite">Bs 0</strong>
            <p class="ayuda">Abre: {{ auth()->user()->nombre_completo }}</p>
            <p class="ayuda">Fecha y hora: {{ now()->format('d/m/Y H:i') }}</p>
            <button class="boton boton--bloque" type="submit">Abrir caja</button>
        </div>
    </form>
    <p class="ayuda">Solo puede haber una caja abierta a la vez; después de cerrarla se puede abrir otra.</p>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var formulario = document.getElementById('apertura');
    if (!formulario) return;
    var campos = formulario.querySelectorAll('input[data-centavos]');
    function bs(centavos) { return 'Bs ' + (centavos % 100 === 0 ? centavos / 100 : (centavos / 100).toFixed(2)); }
    function calcular() {
        var total = 0;
        campos.forEach(function (c) {
            var subtotal = Number(c.dataset.centavos) * Math.max(0, parseInt(c.value, 10) || 0);
            total += subtotal;
            formulario.querySelector('[data-subtotal="' + c.dataset.centavos + '"]').textContent = bs(subtotal);
        });
        document.getElementById('saldo').textContent = bs(total);
    }
    campos.forEach(function (c) {
        c.addEventListener('input', calcular);
        c.addEventListener('focus', function () { c.select(); });
    });
    calcular();
})();
</script>
@endpush

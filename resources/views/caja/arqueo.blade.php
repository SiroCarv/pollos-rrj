{{-- Arqueo de una caja cerrada, listo para imprimir (SCRUM-43). Los estilos van aquí porque la app lo abre sin hojas externas. --}}
@php
    $fecha = fn ($f) => $f ? $f->format('d/m/Y H:i') : '—';
    $bs = fn ($v) => 'Bs ' . dinero($v);
    $texto = function ($dif) use ($bs) {
        $r = \App\Services\Caja::resultado((float) $dif);

        return $r === 'cuadra' ? 'Cuadra' : ($r === 'faltante' ? 'Faltante ' : 'Sobrante ') . $bs(abs((float) $dif));
    };
    $apertura = $caja->conteos->where('momento', 'apertura')->keyBy(fn ($c) => (int) round($c->denominacion * 100));
    $cierre = $caja->conteos->where('momento', 'cierre')->keyBy(fn ($c) => (int) round($c->denominacion * 100));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Arqueo de la caja N° {{ $caja->id }} · Pollos RR&amp;J</title>
    <style>
        body { font-family: Calibri, "Segoe UI", Arial, sans-serif; color: #111; margin: 0; padding: 20px; font-size: 14px; }
        main { max-width: 520px; margin: 0 auto; }
        h1 { font-size: 20px; margin: 0 0 2px; }
        h2 { font-size: 15px; margin: 18px 0 6px; }
        p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 3px 0; text-align: left; }
        td + td, th + th { text-align: right; }
        .total td { border-top: 1px solid #999; font-weight: 700; }
        .acciones-web { display: flex; gap: 16px; align-items: center; margin-bottom: 14px; }
        .acciones-web button { font: inherit; padding: 6px 18px; cursor: pointer; }
        @media print { .acciones-web { display: none; } }
    </style>
</head>
<body>
<main>
    @if ($enWeb ?? false)
        {{-- Solo en el panel web (SCRUM-44): la app imprime la hoja con su propio botón. --}}
        <div class="acciones-web">
            <button type="button" onclick="window.print()">Imprimir</button>
            <a href="{{ route('cajas.index') }}">Volver al historial de cajas</a>
        </div>
    @endif
    <h1>Pollos RR&amp;J</h1>
    <p>Arqueo de la caja N° {{ $caja->id }}</p>
    <p>Fecha de trabajo: {{ $caja->fecha_trabajo->format('d/m/Y') }}</p>
    <p>Abrió: {{ $caja->usuario?->nombre_completo }} · {{ $fecha($caja->fecha_hora_apertura) }}</p>
    <p>Cerró: {{ $caja->usuarioCierre?->nombre_completo ?? '—' }} · {{ $fecha($caja->fecha_hora_cierre) }}</p>

    <h2>Resumen de movimientos</h2>
    <table>
        <tr><td>Saldo inicial</td><td>{{ $bs($caja->caja_inicial) }}</td></tr>
        <tr><td>Ingresos en efectivo (sin delivery)</td><td>{{ $bs($caja->total_efectivo_sistema) }}</td></tr>
        <tr><td>Ingresos por QR (incluye delivery)</td><td>{{ $bs($caja->total_qr_sistema) }}</td></tr>
        <tr><td>Saldo neto (inicial + ingresos)</td><td>{{ $bs($caja->saldo_neto ?? $caja->caja_inicial + $caja->total_recaudado) }}</td></tr>
        <tr class="total"><td>Total recaudado (efectivo + QR)</td><td>{{ $bs($caja->total_recaudado) }}</td></tr>
    </table>

    <h2>Cuadre de efectivo</h2>
    <table>
        <tr><td>Efectivo esperado</td><td>{{ $bs($caja->efectivo_esperado ?? $caja->caja_inicial + $caja->total_efectivo_sistema) }}</td></tr>
        <tr><td>Efectivo contado</td><td>{{ $bs($caja->efectivo_contado) }}</td></tr>
        <tr class="total"><td>Resultado</td><td>{{ $texto($caja->diferencia_efectivo) }}</td></tr>
    </table>

    <h2>Cuadre de QR</h2>
    <table>
        <tr><td>QR registrado</td><td>{{ $bs($caja->total_qr_sistema) }}</td></tr>
        <tr><td>QR en la cuenta</td><td>{{ $caja->qr_en_cuenta !== null ? $bs($caja->qr_en_cuenta) : '—' }}</td></tr>
        <tr class="total"><td>Resultado</td><td>{{ $caja->diferencia_qr !== null ? $texto($caja->diferencia_qr) : '—' }}</td></tr>
        <tr><td>De ese QR, delivery (transferir al motoquero)</td><td>{{ $bs($caja->total_delivery_qr) }}</td></tr>
    </table>

    @if ($cierre->isNotEmpty() || $apertura->isNotEmpty())
        <h2>Billetes y monedas</h2>
        <table>
            <tr><th>Denominación</th><th>Al abrir</th><th>Al cerrar</th><th>Subtotal al cerrar</th></tr>
            @foreach (\App\Services\Caja::DENOMINACIONES as $d)
                <tr>
                    <td>{{ \App\Services\Caja::etiqueta($d) }}</td>
                    <td>{{ $apertura->get($d)?->cantidad ?? '—' }}</td>
                    <td>{{ $cierre->get($d)?->cantidad ?? '—' }}</td>
                    <td>{{ $cierre->get($d) ? $bs($cierre->get($d)->subtotal) : '—' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($caja->observaciones)
        <h2>{{ \App\Services\Caja::resultado((float) $caja->diferencia_efectivo) === 'cuadra' && \App\Services\Caja::resultado((float) $caja->diferencia_qr) === 'cuadra' ? 'Observaciones' : 'Motivo del cierre sin cuadrar' }}</h2>
        <p>{{ $caja->observaciones }}</p>
    @endif

    <p style="margin-top: 36px">Firma: ______________________________</p>
</main>
</body>
</html>

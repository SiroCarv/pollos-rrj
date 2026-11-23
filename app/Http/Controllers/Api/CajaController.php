<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ArqueoCaja;
use App\Models\Pedido;
use App\Services\Jornada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Apertura, conteo de billetes y cierre de la jornada (CU-03). Solo la propietaria. */
class CajaController extends Controller
{
    public const DENOMINACIONES = [200, 100, 50, 20, 10, 5, 2, 1];

    public function estado(): JsonResponse
    {
        $jornada = ArqueoCaja::abierta();
        $ultimo = ArqueoCaja::whereNotNull('cerrado_en')->orderByDesc('fecha_trabajo')->first();

        return response()->json([
            'abierta'        => $jornada !== null,
            'fecha_trabajo'  => ($jornada?->fecha_trabajo ?? Jornada::fechaTrabajo())->toDateString(),
            'caja_inicial'   => $jornada ? (float) $jornada->caja_inicial : null,
            'ya_conto'       => $jornada?->efectivo_contado !== null,
            'denominaciones' => self::DENOMINACIONES,
            'ultimo_cierre'  => $ultimo ? ['fecha_trabajo' => $ultimo->fecha_trabajo->toDateString(), 'diferencia' => (float) $ultimo->diferencia] : null,
        ]);
    }

    /** La propietaria anota la caja inicial y abre la jornada. */
    public function abrir(Request $request): JsonResponse
    {
        if (ArqueoCaja::abierta()) {
            return response()->json(['message' => 'Ya hay una jornada abierta.'], 422);
        }

        $datos = $request->validate(['caja_inicial' => ['required', 'numeric', 'min:0', 'max:100000']],
            ['caja_inicial.required' => 'Anote la caja inicial con la que abre la jornada.']);

        $fecha = Jornada::fechaTrabajo()->toDateString();
        if (ArqueoCaja::where('fecha_trabajo', $fecha)->exists()) {
            throw ValidationException::withMessages(['caja_inicial' => 'La jornada del ' . $fecha . ' ya tiene su arqueo.']);
        }

        ArqueoCaja::create(['usuario_id' => $request->user()->id, 'fecha_trabajo' => $fecha, 'caja_inicial' => $datos['caja_inicial']]);

        return $this->estado()->setStatusCode(201);
    }

    /** Conteo de billetes y monedas: compara con lo que dice el sistema y devuelve el resultado. */
    public function contar(Request $request): JsonResponse
    {
        $jornada = ArqueoCaja::abierta();
        if (! $jornada) {
            return response()->json(['message' => 'Primero abra la jornada con la caja inicial.'], 422);
        }

        $datos = $request->validate([
            'conteo'        => ['required', 'array'],
            'conteo.*'      => ['integer', 'min:0', 'max:5000'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $contado = 0;
        foreach (self::DENOMINACIONES as $d) {
            $contado += $d * (int) ($datos['conteo'][$d] ?? 0);
        }

        $jornada->update($this->totales($jornada) + ['efectivo_contado' => $contado, 'observaciones' => $datos['observaciones'] ?? null]);
        $jornada->update(['diferencia' => $contado - $this->esperado($jornada)]);

        return response()->json($this->resultado($jornada->fresh()));
    }

    /** Cierra la jornada: recalcula con las ventas finales y guarda el arqueo. */
    public function cerrar(): JsonResponse
    {
        $jornada = ArqueoCaja::abierta();
        if (! $jornada || $jornada->efectivo_contado === null) {
            return response()->json(['message' => 'Primero cuente el efectivo de la caja.'], 422);
        }

        $jornada->update($this->totales($jornada));
        $jornada->update(['diferencia' => $jornada->efectivo_contado - $this->esperado($jornada), 'cerrado_en' => now()]);

        return response()->json($this->resultado($jornada->fresh()) + ['cerrada' => true]);
    }

    private function resultado(ArqueoCaja $j): array
    {
        $dif = (float) $j->diferencia;

        return [
            'fecha_trabajo'    => $j->fecha_trabajo->toDateString(),
            'caja_inicial'     => (float) $j->caja_inicial,
            'total_efectivo'   => (float) $j->total_efectivo_sistema,   // ventas en efectivo SIN delivery
            'total_qr'         => (float) $j->total_qr_sistema,         // cobrado por QR, CON delivery
            'delivery_qr'      => (float) $j->total_delivery_qr,        // parte del QR que se transfiere al motoquero
            'total_recaudado'  => (float) $j->total_ventas_sistema,     // efectivo (sin delivery) + QR
            'esperado'         => $this->esperado($j),
            'contado'          => (float) $j->efectivo_contado,
            'diferencia'       => $dif,
            'resultado'        => $dif == 0.0 ? 'cuadra' : ($dif < 0 ? 'faltante' : 'sobrante'),
        ];
    }

    /** Efectivo esperado = caja inicial + ventas en efectivo sin la tarifa de delivery (la cobra el motoquero). */
    private function esperado(ArqueoCaja $j): float
    {
        return (float) $j->caja_inicial + (float) $j->total_efectivo_sistema;
    }

    private function ventas(ArqueoCaja $j)
    {
        return Pedido::where('fecha_trabajo', $j->fecha_trabajo->toDateString())->where('pagado', true)->get();
    }

    private function totales(ArqueoCaja $j): array
    {
        $v = $this->ventas($j);
        $efectivo = $v->where('metodo_pago', 'efectivo');
        $qr = $v->where('metodo_pago', 'qr');

        // Informe 4.3.1 y RF-05.2: el efectivo va sin delivery (lo cobra el motoquero en mano), el QR va con delivery
        // y el total recaudado es efectivo + QR.
        $efectivoSinDelivery = $efectivo->sum('total') - $efectivo->sum('costo_delivery');

        return [
            'total_efectivo_sistema' => $efectivoSinDelivery,
            'total_qr_sistema'       => $qr->sum('total'),
            'total_delivery_qr'      => $qr->sum('costo_delivery'),
            'total_ventas_sistema'   => $efectivoSinDelivery + $qr->sum('total'),
        ];
    }
}

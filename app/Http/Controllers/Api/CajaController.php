<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ArqueoCaja;
use App\Services\Caja;
use App\Services\Jornada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Apertura, conteo y cierre de la caja desde la app (CU-03). La usan la cajera y la propietaria. */
class CajaController extends Controller
{
    public function __construct(private Caja $caja)
    {
    }

    /** Estado de la caja: la abierta (si la hay), las denominaciones y el último cierre. */
    public function estado(): JsonResponse
    {
        $abierta = ArqueoCaja::abierta();
        $ultimo = ArqueoCaja::where('estado', ArqueoCaja::CERRADA)->orderByDesc('fecha_hora_cierre')->orderByDesc('id')->first();

        return response()->json([
            'abierta'             => $abierta !== null,
            'numero'              => $abierta?->id,
            'abierta_por'         => $abierta?->usuario?->nombre_completo,
            'fecha_hora_apertura' => $abierta?->fecha_hora_apertura?->toIso8601String(),
            'saldo_inicial'       => $abierta ? (float) $abierta->caja_inicial : null,
            'fecha_trabajo'       => ($abierta?->fecha_trabajo ?? Jornada::fechaTrabajo())->toDateString(),
            'ahora'               => now()->toIso8601String(),
            'denominaciones'      => Caja::DENOMINACIONES,
            'ultimo_cierre'       => $ultimo ? [
                'numero'              => $ultimo->id,
                'fecha_trabajo'       => $ultimo->fecha_trabajo->toDateString(),
                'diferencia_efectivo' => (float) $ultimo->diferencia_efectivo,
                'diferencia_qr'       => $ultimo->diferencia_qr !== null ? (float) $ultimo->diferencia_qr : null,
            ] : null,
        ]);
    }

    /** Abre la caja anotando los billetes y monedas con los que empieza; el sistema calcula el saldo inicial. */
    public function abrir(Request $request): JsonResponse
    {
        if (ArqueoCaja::abierta()) {
            return response()->json(['message' => 'Ya hay una caja abierta. Ciérrela antes de abrir otra.'], 422);
        }

        $datos = $request->validate(Caja::reglasConteo() + ['observaciones' => ['nullable', 'string', 'max:255']], Caja::mensajesConteo());
        $this->caja->abrir($request->user(), $datos['conteo'], $datos['observaciones'] ?? null);

        return $this->estado()->setStatusCode(201);
    }

    /** Calcula el arqueo con lo contado, sin guardar nada todavía (M24 y M25). */
    public function contar(Request $request): JsonResponse
    {
        $caja = ArqueoCaja::abierta();
        if (! $caja) {
            return $this->sinCaja();
        }
        $datos = $this->validarCierre($request);

        $arqueo = $this->caja->arqueo($caja, $datos['conteo'], (float) $datos['qr_en_cuenta']);

        return response()->json($arqueo + $this->caja->datosCierre($caja) + $this->permisoCierre($request, $arqueo));
    }

    /** Cierra la caja, guarda la fecha, la hora y quién la cerró (M35). */
    public function cerrar(Request $request): JsonResponse
    {
        $caja = ArqueoCaja::abierta();
        if (! $caja) {
            return $this->sinCaja();
        }
        $datos = $this->validarCierre($request);

        // Si la app mandó el número de la caja que contó, se evita cerrar otra distinta.
        if ($request->filled('numero') && (int) $request->input('numero') !== $caja->id) {
            return response()->json(['message' => 'La caja cambió mientras contaba. Vuelva a abrir la pantalla de cierre.'], 422);
        }

        $arqueo = $this->caja->cerrar($caja, $request->user(), $datos['conteo'], (float) $datos['qr_en_cuenta'], $datos['observaciones'] ?? null);

        return response()->json($arqueo + $this->permisoCierre($request, $arqueo));
    }

    /** Arqueo listo para imprimir (la app lo abre y lo manda a la impresora). */
    public function arqueo(Request $request, ArqueoCaja $caja): View|JsonResponse
    {
        if ($caja->estado !== ArqueoCaja::CERRADA) {
            return response()->json(['message' => 'Esa caja todavía está abierta.'], 422);
        }
        $usuario = $request->user();
        if (! $usuario->tieneRol('Propietaria') && ! in_array($usuario->id, [$caja->usuario_id, $caja->usuario_cierre_id], true)) {
            return response()->json(['message' => 'Solo puede imprimir las cajas que usted abrió o cerró.'], 403);
        }

        return view('caja.arqueo', ['caja' => $caja->load(['usuario', 'usuarioCierre', 'conteos'])]);
    }

    /** Lo que la app necesita para mostrar o no el botón de cierre (SCRUM-56). */
    private function permisoCierre(Request $request, array $arqueo): array
    {
        $cuadra = Caja::cuadra($arqueo);

        return ['cuadra' => $cuadra, 'puede_cerrar_sin_cuadrar' => ! $cuadra && $request->user()->tieneRol('Propietaria')];
    }

    private function validarCierre(Request $request): array
    {
        return $request->validate(Caja::reglasConteo() + [
            'qr_en_cuenta'  => ['required', 'numeric', 'min:0', 'max:1000000'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ], Caja::mensajesConteo() + [
            'qr_en_cuenta.required' => 'Anote el total QR que figura en la cuenta (si no hubo, escriba 0).',
            'qr_en_cuenta.numeric'  => 'El total QR debe ser un número.',
        ]);
    }

    private function sinCaja(): JsonResponse
    {
        return response()->json(['message' => 'No hay una caja abierta.', 'codigo' => 'caja_cerrada'], 409);
    }
}

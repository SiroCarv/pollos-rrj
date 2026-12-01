<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use App\Services\Arroz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cola de cocina por hora de llegada, cambio de estado (CU-13 y CU-14) y arroz agotado (CU-15). */
class CocinaController extends Controller
{
    public function cola(): JsonResponse
    {
        $pedidos = Pedido::with(['detalles.producto', 'zona'])
            ->where('pagado', true)
            ->whereIn('estado', ['pendiente', 'en_preparacion'])
            ->orderBy('fecha_hora_pedido')
            ->get();

        // Con el arroz agotado, la cola muestra el aviso (SCRUM-34).
        return response()->json(['pedidos' => PedidoResource::collection($pedidos)->resolve()] + Arroz::estado());
    }

    /** Estado del aviso de arroz agotado (M21). */
    public function arroz(): JsonResponse
    {
        return response()->json(Arroz::estado());
    }

    /** Marca o desmarca el arroz como agotado (SCRUM-34, CU-15). Vale para los pedidos que entren desde ahora. */
    public function marcarArroz(Request $request): JsonResponse
    {
        $datos = $request->validate(['agotado' => ['required', 'boolean']], ['agotado.required' => 'Indique si el arroz está agotado.']);
        Arroz::marcar((bool) $datos['agotado']);

        return $this->arroz();
    }

    /** Pendiente -> en preparación (SCRUM-32: cambio de estado del pedido). */
    public function iniciar(Pedido $pedido): JsonResponse
    {
        // Solo cambia si sigue pendiente en este instante: la cajera puede estar anulándolo (SCRUM-46).
        $iniciado = Pedido::whereKey($pedido->id)->where('estado', 'pendiente')
            ->update(['estado' => 'en_preparacion', 'fecha_hora_cocina_inicio' => now()]);
        $pedido->refresh();

        if (! $iniciado) {
            $mensaje = $pedido->estado === 'anulado' ? 'El pedido fue anulado en caja: no se prepara.' : 'Solo se puede iniciar un pedido pendiente.';

            return response()->json(['message' => $mensaje], 422);
        }

        return (new PedidoResource($pedido->load(['detalles.producto', 'zona'])))->response();
    }

    /** En preparación -> listo: caja lo ve resaltado en "Pedidos del día". */
    public function listo(Pedido $pedido): JsonResponse
    {
        if ($pedido->estado !== 'en_preparacion') {
            return response()->json(['message' => 'Solo se puede marcar como listo un pedido en preparación.'], 422);
        }

        $pedido->update(['estado' => 'listo', 'fecha_hora_listo' => now()]);

        return (new PedidoResource($pedido->load(['detalles.producto', 'zona'])))->response();
    }
}

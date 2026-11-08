<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PedidoResource;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;

/** Cola de cocina por hora de llegada y cambio de estado (CU-13 y CU-14). */
class CocinaController extends Controller
{
    public function cola(): JsonResponse
    {
        $pedidos = Pedido::with(['detalles.producto', 'zona'])
            ->where('pagado', true)
            ->whereIn('estado', ['pendiente', 'en_preparacion'])
            ->orderBy('fecha_hora_pedido')
            ->get();

        return response()->json(['pedidos' => PedidoResource::collection($pedidos)->resolve()]);
    }

    /** Pendiente -> en preparación. Desde aquí el pedido ya no se puede anular (política de no devoluciones). */
    public function iniciar(Pedido $pedido): JsonResponse
    {
        if ($pedido->estado !== 'pendiente') {
            return response()->json(['message' => 'Solo se puede iniciar un pedido pendiente.'], 422);
        }

        $pedido->update(['estado' => 'en_preparacion', 'fecha_hora_cocina_inicio' => now()]);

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

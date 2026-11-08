<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Pedido tal como lo recibe la app Kotlin. Los importes son números (Bs). */
class PedidoResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'estado'            => $this->estado,
            'estado_texto'      => $this->estado_texto,
            'tipo_pedido'       => $this->tipo_pedido,
            'canal_texto'       => $this->canal_texto,
            'tipo_entrega'      => $this->tipo_entrega,
            'entrega_texto'     => $this->entrega_texto,
            'cliente_nombre'    => $this->cliente_nombre,
            'cliente_telefono'  => $this->cliente_telefono,
            'zona'              => $this->whenLoaded('zona', fn () => $this->zona?->nombre),
            'hay_lluvia'        => (bool) $this->hay_lluvia,
            'subtotal'          => (float) $this->subtotal,
            'costo_delivery'    => (float) $this->costo_delivery,
            'total'             => (float) $this->total,
            'pagado'            => (bool) $this->pagado,
            'metodo_pago'       => $this->metodo_pago,
            'monto_recibido'    => $this->monto_recibido !== null ? (float) $this->monto_recibido : null,
            'cambio'            => $this->cambio !== null ? (float) $this->cambio : null,
            'fecha_trabajo'     => $this->fecha_trabajo?->toDateString(),
            'hora_pedido'       => $this->fecha_hora_pedido?->toIso8601String(),
            'hora_cocina_inicio' => $this->fecha_hora_cocina_inicio?->toIso8601String(),
            'minutos_espera'    => in_array($this->estado, ['pendiente', 'en_preparacion'], true)
                ? max(0, (int) $this->fecha_hora_pedido?->diffInMinutes(now())) : null,
            'detalles'          => $this->whenLoaded('detalles', fn () => $this->detalles->map(fn ($d) => [
                'producto_id'     => $d->producto_id,
                'nombre'          => $d->producto->nombre_corto . ($d->pura_papa ? ' (pura papa)' : ''),
                'cantidad'        => (int) $d->cantidad,
                'pura_papa'       => (bool) $d->pura_papa,
                'precio_unitario' => (float) $d->precio_unitario,
                'subtotal'        => (float) $d->subtotal,
            ])->values()),
        ];
    }
}

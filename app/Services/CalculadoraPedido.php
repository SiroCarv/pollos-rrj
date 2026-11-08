<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\ZonaDelivery;

/**
 * Cálculo del pedido (platos, pura papa, extras, tarifa de la moto y lluvia). El total siempre lo calcula
 * el servidor (RNF-01): la app Kotlin solo envía qué se pidió, nunca los precios.
 *
 * Entrada (ya validada):
 *   platos: [{producto_id, cantidad, pura_papa?}]   extras: [{producto_id, cantidad}]
 *   tipo_entrega: llevar|mesa|delivery   zona_id?   lluvia?
 */
class CalculadoraPedido
{
    public const PURA_PAPA = 'Pura papa (recargo)';

    public function calcular(array $entrada): array
    {
        $platos = $this->agrupar($entrada['platos'] ?? [], 'pura_papa');
        $extras = $this->agrupar($entrada['extras'] ?? []);

        $productos = Producto::with('categoria')->whereIn('id', array_merge(array_keys($platos), array_keys($extras)))->get()->keyBy('id');
        $recargoPapa = (float) (Producto::where('nombre', self::PURA_PAPA)->value('precio') ?? 1);

        $lineas = [];
        $platosSubtotal = 0.0;
        foreach ($platos as $id => $item) {
            $p = $productos[$id] ?? null;
            if (! $p || $item['cantidad'] < 1) {
                continue;
            }
            $cantidad = $item['cantidad'];
            // La pura papa solo existe en el pollo económico; no puede superar las unidades pedidas.
            $conPapa = $p->categoria->nombre === 'Pollo' ? min($item['pura_papa'], $cantidad) : 0;
            $sinPapa = $cantidad - $conPapa;

            if ($sinPapa > 0) {
                $lineas[] = $this->linea($p, $sinPapa, (float) $p->precio, false);
            }
            if ($conPapa > 0) {
                $lineas[] = $this->linea($p, $conPapa, (float) $p->precio + $recargoPapa, true);
            }
            $platosSubtotal += $cantidad * (float) $p->precio + $conPapa * $recargoPapa;
        }

        $extrasSubtotal = 0.0;
        foreach ($extras as $id => $item) {
            $p = $productos[$id] ?? null;
            if (! $p || $item['cantidad'] < 1) {
                continue;
            }
            $lineas[] = $this->linea($p, $item['cantidad'], (float) $p->precio, false);
            $extrasSubtotal += $item['cantidad'] * (float) $p->precio;
        }

        $subtotal = $platosSubtotal + $extrasSubtotal;

        $zona = null;
        $tarifa = 0.0;
        $recargo = 0.0;
        if (($entrada['tipo_entrega'] ?? null) === 'delivery' && ! empty($entrada['zona_id'])) {
            $zona = ZonaDelivery::find($entrada['zona_id']);
            if ($zona) {
                $tarifa = (float) $zona->tarifa_base;
                $recargo = ! empty($entrada['lluvia']) ? (float) $zona->recargo_lluvia : 0.0;
            }
        }

        return [
            'lineas'         => $lineas,
            'platos'         => $platosSubtotal,
            'extras'         => $extrasSubtotal,
            'subtotal'       => $subtotal,
            'zona'           => $zona,
            'tarifa'         => $tarifa,
            'recargo'        => $recargo,
            'costo_delivery' => $tarifa + $recargo,
            'total'          => $subtotal + $tarifa + $recargo,
        ];
    }

    /** Une repetidos del mismo producto: [{producto_id, cantidad, pura_papa}] -> [id => [cantidad, pura_papa]]. */
    private function agrupar(array $items, ?string $extra = null): array
    {
        $out = [];
        foreach ($items as $i) {
            $id = (int) ($i['producto_id'] ?? 0);
            $out[$id] ??= ['cantidad' => 0, 'pura_papa' => 0];
            $out[$id]['cantidad'] += (int) ($i['cantidad'] ?? 0);
            $out[$id]['pura_papa'] += $extra ? (int) ($i[$extra] ?? 0) : 0;
        }

        return $out;
    }

    private function linea(Producto $p, int $cantidad, float $unitario, bool $puraPapa): array
    {
        return [
            'producto_id'     => $p->id,
            'nombre'          => $p->nombre_corto . ($puraPapa ? ' (pura papa)' : ''),
            'cantidad'        => $cantidad,
            'pura_papa'       => $puraPapa,
            'precio_unitario' => $unitario,
            'subtotal'        => $cantidad * $unitario,
        ];
    }
}

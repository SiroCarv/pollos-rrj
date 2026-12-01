<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\ZonaDelivery;

/**
 * Cálculo del pedido (platos, pura papa, puro arroz, extras, tarifa de la moto y lluvia). El total siempre lo calcula
 * el servidor (RNF-01): la app Kotlin solo envía qué se pidió, nunca los precios.
 *
 * Entrada (ya validada):
 *   platos: [{producto_id, cantidad, pura_papa?, puro_arroz?}]   extras: [{producto_id, cantidad}]
 *   tipo_entrega: llevar|mesa|delivery   zona_id?   lluvia?
 */
class CalculadoraPedido
{
    public const PURA_PAPA = 'Pura papa (recargo)';
    public const PURO_ARROZ = 'Puro arroz (recargo)';

    /** Los dos recargos se guardan como productos, pero no se venden sueltos. */
    public const RECARGOS = [self::PURA_PAPA, self::PURO_ARROZ];

    /** Precio de un recargo; null si se eliminó del menú (ya no se ofrece). Bs 1 si todavía no está cargado. */
    public static function recargo(string $nombre): ?float
    {
        $precio = Producto::where('nombre', $nombre)->value('precio');
        if ($precio !== null) {
            return (float) $precio;
        }

        return Producto::onlyTrashed()->where('nombre', $nombre)->exists() ? null : 1.0;
    }

    public function calcular(array $entrada): array
    {
        $platos = $this->agrupar($entrada['platos'] ?? []);
        $extras = $this->agrupar($entrada['extras'] ?? []);

        $productos = Producto::with('categoria')->whereIn('id', array_merge(array_keys($platos), array_keys($extras)))->get()->keyBy('id');
        // Un recargo eliminado se rechaza antes de llegar aquí (PedidoController).
        $recargoPapa = self::recargo(self::PURA_PAPA) ?? 0;
        $recargoArroz = self::recargo(self::PURO_ARROZ) ?? 0;

        $lineas = [];
        $platosSubtotal = 0.0;
        foreach ($platos as $id => $item) {
            $p = $productos[$id] ?? null;
            if (! $p || $item['cantidad'] < 1) {
                continue;
            }
            $cantidad = $item['cantidad'];
            // Pura papa y puro arroz solo existen en el pollo económico; entre las dos no pueden superar las unidades pedidas.
            $esPollo = $p->categoria->nombre === 'Pollo';
            $conPapa = $esPollo ? max(0, min($item['pura_papa'], $cantidad)) : 0;
            $conArroz = $esPollo ? max(0, min($item['puro_arroz'], $cantidad - $conPapa)) : 0;
            $normales = $cantidad - $conPapa - $conArroz;

            if ($normales > 0) {
                $lineas[] = $this->linea($p, $normales, (float) $p->precio);
            }
            if ($conPapa > 0) {
                $lineas[] = $this->linea($p, $conPapa, (float) $p->precio + $recargoPapa, puraPapa: true);
            }
            if ($conArroz > 0) {
                $lineas[] = $this->linea($p, $conArroz, (float) $p->precio + $recargoArroz, puroArroz: true);
            }
            $platosSubtotal += $cantidad * (float) $p->precio + $conPapa * $recargoPapa + $conArroz * $recargoArroz;
        }

        $extrasSubtotal = 0.0;
        foreach ($extras as $id => $item) {
            $p = $productos[$id] ?? null;
            if (! $p || $item['cantidad'] < 1) {
                continue;
            }
            $lineas[] = $this->linea($p, $item['cantidad'], (float) $p->precio);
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

    /** Nombre de una línea tal como la ven la cajera y cocina: "Contra (puro arroz)". */
    public static function nombreLinea(Producto $p, bool $puraPapa, bool $puroArroz): string
    {
        return $p->nombre_corto . ($puraPapa ? ' (pura papa)' : '') . ($puroArroz ? ' (puro arroz)' : '');
    }

    /** Une repetidos del mismo producto: [{producto_id, cantidad, ...}] -> [id => [cantidad, pura_papa, puro_arroz]]. */
    private function agrupar(array $items): array
    {
        $out = [];
        foreach ($items as $i) {
            $id = (int) ($i['producto_id'] ?? 0);
            $out[$id] ??= ['cantidad' => 0, 'pura_papa' => 0, 'puro_arroz' => 0];
            foreach (['cantidad', 'pura_papa', 'puro_arroz'] as $campo) {
                $out[$id][$campo] += (int) ($i[$campo] ?? 0);
            }
        }

        return $out;
    }

    private function linea(Producto $p, int $cantidad, float $unitario, bool $puraPapa = false, bool $puroArroz = false): array
    {
        return [
            'producto_id'     => $p->id,
            'nombre'          => self::nombreLinea($p, $puraPapa, $puroArroz),
            'cantidad'        => $cantidad,
            'pura_papa'       => $puraPapa,
            'puro_arroz'      => $puroArroz,
            'precio_unitario' => $unitario,
            'subtotal'        => $cantidad * $unitario,
        ];
    }
}

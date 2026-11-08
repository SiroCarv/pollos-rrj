<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\ZonaDelivery;
use App\Services\CalculadoraPedido;
use App\Services\Jornada;
use Illuminate\Http\JsonResponse;

/** Datos que la app necesita para armar un pedido: menú, extras, barrios y billetes. */
class MenuController extends Controller
{
    public const BILLETES = [10, 20, 50, 100, 200];

    public function __invoke(): JsonResponse
    {
        $productos = Producto::with('categoria')->where('disponible', true)->orderBy('id')->get();
        $item = fn (Producto $p) => ['id' => $p->id, 'nombre' => $p->nombre, 'nombre_corto' => $p->nombre_corto, 'categoria' => $p->categoria->nombre, 'precio' => (float) $p->precio];

        return response()->json([
            'platos'          => $productos->filter(fn ($p) => in_array($p->categoria->nombre, ['Pollo', 'Hamburguesa', 'Salchipapa'], true))->map($item)->values(),
            'extras'          => $productos->filter(fn ($p) => $p->categoria->nombre === 'Extra' && $p->nombre !== CalculadoraPedido::PURA_PAPA)->map($item)->values(),
            'recargo_pura_papa' => (float) (Producto::where('nombre', CalculadoraPedido::PURA_PAPA)->value('precio') ?? 1),
            'zonas'           => ZonaDelivery::where('activo', true)->orderBy('id')->get()->map(fn ($z) => [
                'id' => $z->id, 'nombre' => $z->nombre, 'tarifa_base' => (float) $z->tarifa_base, 'recargo_lluvia' => (float) $z->recargo_lluvia,
            ])->values(),
            'billetes'        => self::BILLETES,
            'canales'         => \App\Models\Pedido::CANALES,
            'entregas'        => \App\Models\Pedido::ENTREGAS,
            'fecha_trabajo'   => Jornada::fechaTrabajo()->toDateString(),
        ]);
    }
}

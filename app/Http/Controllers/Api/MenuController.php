<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ArqueoCaja;
use App\Models\Producto;
use App\Models\ZonaDelivery;
use App\Services\Caja;
use App\Services\CalculadoraPedido;
use App\Services\Jornada;
use Illuminate\Http\JsonResponse;

/** Datos que la app necesita para armar un pedido: menú con sus imágenes, extras, barrios y denominaciones. */
class MenuController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $productos = Producto::with('categoria')->where('disponible', true)->orderBy('id')->get();
        $item = fn (Producto $p) => ['id' => $p->id, 'nombre' => $p->nombre, 'nombre_corto' => $p->nombre_corto, 'categoria' => $p->categoria->nombre, 'precio' => (float) $p->precio, 'imagen' => $p->imagen];

        return response()->json([
            'platos'          => $productos->filter(fn ($p) => in_array($p->categoria->nombre, ['Pollo', 'Hamburguesa', 'Salchipapa'], true))->map($item)->values(),
            'extras'          => $productos->filter(fn ($p) => $p->categoria->nombre === 'Extra' && ! in_array($p->nombre, CalculadoraPedido::RECARGOS, true))->map($item)->values(),
            'recargo_pura_papa'  => CalculadoraPedido::recargo(CalculadoraPedido::PURA_PAPA),
            'recargo_puro_arroz' => CalculadoraPedido::recargo(CalculadoraPedido::PURO_ARROZ),
            'zonas'           => ZonaDelivery::porNombre(ZonaDelivery::where('activo', true)->get())->map(fn ($z) => [
                'id' => $z->id, 'nombre' => $z->nombre, 'tarifa_base' => (float) $z->tarifa_base, 'recargo_lluvia' => (float) $z->recargo_lluvia,
            ])->values(),
            // En centavos: 20000 = Bs 200, 50 = Bs 0,50 (las mismas de la caja).
            'denominaciones'  => Caja::DENOMINACIONES,
            'canales'         => \App\Models\Pedido::CANALES,
            'entregas'        => \App\Models\Pedido::ENTREGAS,
            'fecha_trabajo'   => Jornada::fechaTrabajo()->toDateString(),
            'caja_abierta'    => ArqueoCaja::abierta() !== null,
        ]);
    }
}

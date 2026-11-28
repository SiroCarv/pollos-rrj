<?php

namespace App\Http\Controllers;

use App\Models\CompraProveedor;
use App\Models\Proveedor;
use App\Services\Jornada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Compras de bebidas al proveedor (W09; CU-04, SCRUM-21, RF-06.1). Es un registro: producto, cantidad y monto.
 * La fecha de trabajo la pone el sistema.
 */
class CompraController extends Controller
{
    private const PROVEEDOR_INICIAL = 'Distribuidora de bebidas';

    public function index(): View
    {
        $fechaTrabajo = Jornada::fechaTrabajo();
        $ultima = CompraProveedor::with('proveedor')->orderByDesc('id')->first();

        return view('compras.index', [
            'fechaTrabajo'    => $fechaTrabajo,
            'compras'         => CompraProveedor::orderByDesc('fecha_trabajo')->orderByDesc('id')->limit(15)->get(),
            'totalDelDia'     => CompraProveedor::whereDate('fecha_trabajo', $fechaTrabajo->toDateString())->sum('total'),
            'proveedores'     => Proveedor::orderBy('nombre')->pluck('nombre')->whenEmpty(fn ($c) => $c->push(self::PROVEEDOR_INICIAL)),
            'proveedorActual' => $ultima?->proveedor?->nombre ?? self::PROVEEDOR_INICIAL,
            'productos'       => CompraProveedor::distinct()->orderBy('producto_descripcion')->pluck('producto_descripcion'),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'proveedor' => ['required', 'string', 'max:100'],
            'producto'  => ['required', 'string', 'max:150'],
            'cantidad'  => ['required', 'integer', 'min:1', 'max:100000'],
            'monto'     => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999'],
        ], [
            'proveedor.required' => 'Indique a qué proveedor le compró.',
            'producto.required'  => 'Anote el producto comprado.',
            'cantidad.required'  => 'Anote la cantidad.',
            'cantidad.integer'   => 'La cantidad debe ser un número entero.',
            'cantidad.min'       => 'La cantidad debe ser al menos 1.',
            'cantidad.max'       => 'La cantidad es demasiado grande.',
            'monto.required'     => 'Anote el monto pagado en bolivianos.',
            'monto.numeric'      => 'El monto debe ser un número.',
            'monto.decimal'      => 'El monto admite hasta dos decimales.',
            'monto.gt'           => 'El monto debe ser mayor que cero.',
            'monto.max'          => 'El monto es demasiado grande.',
        ]);

        $proveedor = Proveedor::firstOrCreate(['nombre' => Str::squish($datos['proveedor'])]);

        $compra = CompraProveedor::create([
            'proveedor_id'         => $proveedor->id,
            'usuario_id'           => $request->user()->id,
            'fecha_trabajo'        => Jornada::fechaTrabajo()->toDateString(),
            'producto_descripcion' => Str::squish($datos['producto']),
            'cantidad'             => $datos['cantidad'],
            'precio_unitario'      => round($datos['monto'] / $datos['cantidad'], 2),
            'total'                => $datos['monto'],
        ]);

        return redirect()->route('compras.index')
            ->with('ok', 'Compra guardada: ' . $compra->cantidad . ' × ' . $compra->producto_descripcion . ' por Bs ' . dinero($compra->total) . '.');
    }
}

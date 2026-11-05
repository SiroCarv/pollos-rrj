<?php

namespace App\Http\Controllers;

use App\Models\CompraProveedor;
use App\Models\Proveedor;
use App\Services\Jornada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Compras de bebidas al proveedor (W09, RF-06.1). Solo las bebidas: no se registran insumos de cocina. */
class CompraController extends Controller
{
    public function index(): View
    {
        $hoy = Jornada::fechaTrabajo();

        return view('compras.index', [
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'compras'     => CompraProveedor::with('proveedor')->orderByDesc('fecha_trabajo')->orderByDesc('id')->limit(10)->get(),
            'hoy'         => $hoy,
            'totalHoy'    => CompraProveedor::where('fecha_trabajo', $hoy->toDateString())->sum('total'),
            'sugeridos'   => ['Coca-Cola 2 L', 'Fanta 2 L', 'Sprite 2 L', 'Agua mineral 1 L', 'Coca-Cola 500 ml'],
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'proveedor_id'         => ['required', 'exists:proveedor,id'],
            'producto_descripcion' => ['required', 'string', 'max:150'],
            'cantidad'             => ['required', 'integer', 'min:1', 'max:10000'],
            'total'                => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'fecha_trabajo'        => ['required', 'date', 'before_or_equal:today'],
        ], [
            'proveedor_id.required'         => 'Elija el proveedor.',
            'producto_descripcion.required' => 'Escriba o elija la bebida comprada.',
            'cantidad.required'             => 'Indique la cantidad.',
            'cantidad.min'                  => 'La cantidad debe ser al menos 1.',
            'total.required'                => 'Indique el monto en bolivianos.',
            'total.gt'                      => 'El monto debe ser mayor a cero.',
            'fecha_trabajo.before_or_equal' => 'La fecha de trabajo no puede ser futura.',
        ]);

        CompraProveedor::create([
            'proveedor_id'         => $d['proveedor_id'],
            'usuario_id'           => $request->user()->id,
            'fecha_trabajo'        => $d['fecha_trabajo'],
            'producto_descripcion' => trim($d['producto_descripcion']),
            'cantidad'             => $d['cantidad'],
            'precio_unitario'      => round($d['total'] / $d['cantidad'], 2),
            'total'                => $d['total'],
        ]);

        return redirect()->route('compras.index')->with('ok', 'Compra guardada.');
    }
}

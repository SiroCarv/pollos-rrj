<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Cola de cocina por hora de llegada y cambio de estado (M18 a M20, CU-13 y CU-14). */
class CocinaController extends Controller
{
    public function cola(): View
    {
        $pedidos = Pedido::with('detalles.producto')
            ->where('pagado', true)
            ->whereIn('estado', ['pendiente', 'en_preparacion'])
            ->orderBy('fecha_hora_pedido')
            ->get();

        return view('cocina.cola', compact('pedidos'));
    }

    public function detalle(Pedido $pedido): View
    {
        $pedido->load(['detalles.producto', 'zona']);

        return view('cocina.detalle', compact('pedido'));
    }

    /** Pendiente -> en preparación. Desde aquí el pedido ya no se puede anular (política de no devoluciones). */
    public function iniciar(Pedido $pedido): RedirectResponse
    {
        if ($pedido->estado !== 'pendiente') {
            return back()->withErrors(['estado' => 'Solo se puede iniciar un pedido pendiente.']);
        }

        $pedido->update(['estado' => 'en_preparacion', 'fecha_hora_cocina_inicio' => now()]);

        return redirect()->route('cocina.detalle', $pedido);
    }

    /** En preparación -> listo: caja lo ve resaltado en "Pedidos del día". */
    public function listo(Pedido $pedido): RedirectResponse
    {
        if ($pedido->estado !== 'en_preparacion') {
            return back()->withErrors(['estado' => 'Solo se puede marcar como listo un pedido en preparación.']);
        }

        $pedido->update(['estado' => 'listo', 'fecha_hora_listo' => now()]);

        return redirect()->route('cocina.cola')->with('ok', 'Pedido N° ' . $pedido->id . ' listo. Se avisa en caja.');
    }
}

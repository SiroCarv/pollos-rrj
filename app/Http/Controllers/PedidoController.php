<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\Jornada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pedidos del día para la cajera (M14, M15): consulta, estado visible y entrega (CU-13 paso 3). */
class PedidoController extends Controller
{
    public function lista(Request $request): View
    {
        $estado = $request->query('estado');
        $fecha = Jornada::fechaTrabajo()->toDateString();

        $pedidos = Pedido::where('fecha_trabajo', $fecha)
            ->when(array_key_exists($estado ?? '', Pedido::ESTADOS), fn ($q) => $q->where('estado', $estado))
            ->orderByDesc('id')
            ->get();

        return view('pedidos.lista', ['pedidos' => $pedidos, 'estado' => $estado, 'fecha' => $fecha]);
    }

    public function detalle(Pedido $pedido): View
    {
        $pedido->load(['detalles.producto', 'zona']);

        return view('pedidos.detalle', compact('pedido'));
    }

    /** La cajera entrega el pedido al cliente o al motoquero: solo si cocina ya lo marcó listo. */
    public function entregar(Pedido $pedido): RedirectResponse
    {
        if ($pedido->estado !== 'listo') {
            return back()->withErrors(['estado' => 'Solo se puede entregar un pedido que cocina ya marcó como listo.']);
        }

        $pedido->update(['estado' => 'entregado', 'fecha_hora_entregado' => now()]);

        return redirect()->route('pedidos.detalle', $pedido)->with('ok', 'Pedido N° ' . $pedido->id . ' entregado.');
    }
}

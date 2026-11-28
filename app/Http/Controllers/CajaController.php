<?php

namespace App\Http\Controllers;

use App\Models\ArqueoCaja;
use App\Services\Caja;
use App\Services\Jornada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Apertura de la caja desde el panel web (W19). El conteo para cerrarla se hace en la app. */
class CajaController extends Controller
{
    public function index(): View
    {
        return view('caja.index', [
            'abierta'        => ArqueoCaja::abierta()?->load('usuario'),
            'fechaTrabajo'   => Jornada::fechaTrabajo(),
            'denominaciones' => Caja::DENOMINACIONES,
        ]);
    }

    public function abrir(Request $request, Caja $caja): RedirectResponse
    {
        $datos = $request->validate(Caja::reglasConteo(), Caja::mensajesConteo());
        $nueva = $caja->abrir($request->user(), $datos['conteo']);

        return redirect()->route('caja.index')->with('ok', 'Caja N° ' . $nueva->id . ' abierta con Bs ' . dinero($nueva->caja_inicial) . '.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ArqueoCaja;
use App\Models\Pedido;
use App\Services\Jornada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Arqueo y cierre de caja de cada jornada (M22 a M24, CU-03). Solo la propietaria. */
class CajaController extends Controller
{
    public const DENOMINACIONES = [200, 100, 50, 20, 10, 5, 2, 1];

    public function index(): View
    {
        $jornada = ArqueoCaja::abierta();

        return view('caja.index', [
            'jornada'        => $jornada,
            'fecha'          => $jornada?->fecha_trabajo ?? Jornada::fechaTrabajo(),
            'denominaciones' => self::DENOMINACIONES,
            'ultimo'         => ArqueoCaja::whereNotNull('cerrado_en')->orderByDesc('fecha_trabajo')->first(),
        ]);
    }

    /** M22: la propietaria anota la caja inicial y abre la jornada. */
    public function abrir(Request $request): RedirectResponse
    {
        if (ArqueoCaja::abierta()) {
            return redirect()->route('caja.index');
        }

        $datos = $request->validate(['caja_inicial' => ['required', 'numeric', 'min:0', 'max:100000']],
            ['caja_inicial.required' => 'Anote la caja inicial con la que abre la jornada.']);

        $fecha = Jornada::fechaTrabajo()->toDateString();
        if (ArqueoCaja::where('fecha_trabajo', $fecha)->exists()) {
            return back()->withErrors(['caja_inicial' => 'La jornada del ' . $fecha . ' ya tiene su arqueo.']);
        }

        ArqueoCaja::create(['usuario_id' => $request->user()->id, 'fecha_trabajo' => $fecha, 'caja_inicial' => $datos['caja_inicial']]);

        return redirect()->route('caja.index')->with('ok', 'Jornada abierta con caja inicial de Bs ' . dinero($datos['caja_inicial']) . '.');
    }

    /** M23 -> M24: conteo de billetes y monedas y comparación con lo que dice el sistema. */
    public function contar(Request $request): RedirectResponse
    {
        $jornada = ArqueoCaja::abierta();
        if (! $jornada) {
            return redirect()->route('caja.index');
        }

        $datos = $request->validate([
            'conteo'   => ['required', 'array'],
            'conteo.*' => ['integer', 'min:0', 'max:5000'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $contado = 0;
        foreach (self::DENOMINACIONES as $d) {
            $contado += $d * (int) ($datos['conteo'][$d] ?? 0);
        }

        $jornada->update($this->totales($jornada) + [
            'efectivo_contado' => $contado,
            'observaciones'    => $datos['observaciones'] ?? null,
        ]);
        $jornada->update(['diferencia' => $contado - $this->esperado($jornada)]);

        return redirect()->route('caja.resultado');
    }

    public function resultado(): View|RedirectResponse
    {
        $jornada = ArqueoCaja::abierta();
        if (! $jornada || $jornada->efectivo_contado === null) {
            return redirect()->route('caja.index');
        }

        return view('caja.resultado', ['jornada' => $jornada, 'esperado' => $this->esperado($jornada)]);
    }

    /** Cierra la jornada: recalcula con las ventas finales y guarda el arqueo. */
    public function cerrar(): RedirectResponse
    {
        $jornada = ArqueoCaja::abierta();
        if (! $jornada || $jornada->efectivo_contado === null) {
            return redirect()->route('caja.index');
        }

        $jornada->update($this->totales($jornada));
        $jornada->update(['diferencia' => $jornada->efectivo_contado - $this->esperado($jornada), 'cerrado_en' => now()]);

        return redirect()->route('caja.index')->with('ok', 'Jornada del ' . $jornada->fecha_trabajo->format('d/m/Y') . ' cerrada.');
    }

    /** Efectivo esperado = caja inicial + ventas en efectivo sin la tarifa de delivery (la cobra el motoquero). */
    private function esperado(ArqueoCaja $j): float
    {
        return (float) $j->caja_inicial + (float) $j->total_efectivo_sistema - $this->deliveryEfectivo($j);
    }

    private function deliveryEfectivo(ArqueoCaja $j): float
    {
        return (float) $this->ventas($j)->where('metodo_pago', 'efectivo')->sum('costo_delivery');
    }

    private function ventas(ArqueoCaja $j)
    {
        return Pedido::where('fecha_trabajo', $j->fecha_trabajo->toDateString())->where('pagado', true)->where('estado', '!=', 'anulado')->get();
    }

    private function totales(ArqueoCaja $j): array
    {
        $v = $this->ventas($j);

        return [
            'total_ventas_sistema'   => $v->sum('total'),
            'total_efectivo_sistema' => $v->where('metodo_pago', 'efectivo')->sum('total'),
            'total_qr_sistema'       => $v->where('metodo_pago', 'qr')->sum('total'),
            'total_delivery_qr'      => $v->where('metodo_pago', 'qr')->sum('costo_delivery'),
        ];
    }
}

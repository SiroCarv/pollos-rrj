<?php

namespace App\Http\Controllers;

use App\Models\ArqueoCaja;
use App\Services\Caja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Historial de cajas (W20; CU-18, SCRUM-44, RF-05.4): número, usuario, estado, apertura, cierre, ingresos y saldo neto
 * de cada caja, con búsqueda, registros por página y la impresión de su arqueo. Solo lo ve la propietaria.
 */
class HistorialCajaController extends Controller
{
    public const POR_PAGINA = [10, 25, 50];

    public function index(Request $request, Caja $caja): View
    {
        $buscar = mb_substr(trim((string) $request->query('buscar', '')), 0, 50);
        $porPagina = in_array((int) $request->query('por'), self::POR_PAGINA, true) ? (int) $request->query('por') : self::POR_PAGINA[0];

        $cajas = ArqueoCaja::with('usuario')
            ->when($buscar !== '', fn (Builder $q) => $this->filtrar($q, $buscar))
            ->orderByDesc('id')
            ->paginate($porPagina)->withQueryString();

        // La caja abierta todavía no guardó sus totales: se calculan con las ventas que tiene ahora.
        $cajas->getCollection()->each(function (ArqueoCaja $c) use ($caja) {
            if ($c->estado === ArqueoCaja::ABIERTA || $c->saldo_neto === null) {
                $m = $caja->movimientos($c);
                $c->total_efectivo_sistema = $m['ingresos_efectivo'];
                $c->total_qr_sistema = $m['ingresos_qr'];
                $c->saldo_neto = $m['saldo_neto'];
            }
        });

        return view('cajas.index', compact('cajas', 'buscar', 'porPagina') + ['opciones' => self::POR_PAGINA]);
    }

    /** Arqueo de una caja cerrada, listo para imprimir. */
    public function arqueo(ArqueoCaja $caja): View|RedirectResponse
    {
        if ($caja->estado !== ArqueoCaja::CERRADA) {
            return redirect()->route('cajas.index')->withErrors(['caja' => 'La caja N° ' . $caja->id . ' todavía está abierta: no tiene arqueo.']);
        }

        return view('caja.arqueo', ['caja' => $caja->load(['usuario', 'usuarioCierre', 'conteos']), 'enWeb' => true]);
    }

    /** Busca por número de caja, usuario, estado o fecha (dd/mm o dd/mm/aaaa) de apertura o cierre. */
    private function filtrar(Builder $consulta, string $buscar): void
    {
        if (preg_match('#^(\d{1,2})/(\d{1,2})(?:/(\d{4}))?$#', $buscar, $f)) {
            $anios = isset($f[3]) ? [(int) $f[3]] : [now()->year, now()->year - 1];
            $fechas = [];
            foreach ($anios as $anio) {
                if (checkdate((int) $f[2], (int) $f[1], $anio)) {
                    $fechas[] = Carbon::create($anio, (int) $f[2], (int) $f[1])->toDateString();
                }
            }
            $consulta->where(function (Builder $q) use ($fechas) {
                $q->whereRaw('1 = 0');
                foreach ($fechas as $fecha) {
                    $q->orWhereDate('fecha_trabajo', $fecha)->orWhereDate('fecha_hora_apertura', $fecha)->orWhereDate('fecha_hora_cierre', $fecha);
                }
            });

            return;
        }

        if (ctype_digit($buscar)) {
            $consulta->whereKey((int) $buscar);

            return;
        }

        $patron = '%' . addcslashes($buscar, '%_\\') . '%';
        $consulta->where(fn (Builder $q) => $q
            ->whereHas('usuario', fn (Builder $u) => $u->where('usuario', 'like', $patron)->orWhere('nombre_completo', 'like', $patron))
            ->orWhere('estado', 'like', $patron));
    }
}

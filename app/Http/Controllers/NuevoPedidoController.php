<?php

namespace App\Http\Controllers;

use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\ZonaDelivery;
use App\Services\Jornada;
use App\Services\PedidoCarrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Nuevo pedido en pasos (mockups M05 a M13). Casos de uso CU-10 (registrar pedido) y CU-11 (cobrar).
 * Sprint 1: platos y canal/tipo de entrega. Sprint 2: extras. Sprint 3: delivery, resumen y cobro.
 */
class NuevoPedidoController extends Controller
{
    public const BILLETES = [10, 20, 50, 100, 200];

    public function __construct(private PedidoCarrito $carrito)
    {
    }

    /** Nuevo pedido: empieza de cero. */
    public function iniciar(): RedirectResponse
    {
        $this->carrito->vaciar();

        return redirect()->route('pedidos.platos');
    }

    // ---------- Paso 1: platos (M05) ----------

    public function platos(): View
    {
        $pollo = Producto::where('disponible', true)->whereHas('categoria', fn ($q) => $q->where('nombre', 'Pollo'))->orderBy('id')->get();
        $otros = Producto::where('disponible', true)->whereHas('categoria', fn ($q) => $q->whereIn('nombre', ['Hamburguesa', 'Salchipapa']))->orderBy('id')->get();

        return view('pedidos.platos', [
            'pollo'    => $pollo,
            'otros'    => $otros,
            'cantidad' => $this->carrito->datos()['platos'] ?? [],
        ]);
    }

    public function guardarPlatos(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'platos'   => ['required', 'array'],
            'platos.*' => ['integer', 'min:0', 'max:50'],
        ], ['platos.required' => 'Toque al menos un plato para continuar.']);

        $validos = Producto::where('disponible', true)->whereHas('categoria', fn ($q) => $q->whereIn('nombre', ['Pollo', 'Hamburguesa', 'Salchipapa']))
            ->pluck('id')->all();

        $platos = collect($datos['platos'])
            ->filter(fn ($cant, $id) => $cant > 0 && in_array((int) $id, $validos, true))
            ->mapWithKeys(fn ($cant, $id) => [(int) $id => (int) $cant])
            ->all();

        if (! $platos) {
            return back()->withErrors(['platos' => 'Toque al menos un plato para continuar.']);
        }

        // Si se quitó un plato, también se quita su pura papa.
        $puraPapa = collect($this->carrito->datos()['pura_papa'] ?? [])->only(array_keys($platos))->all();
        $this->carrito->guardar(['platos' => $platos, 'pura_papa' => $puraPapa]);

        return redirect()->route('pedidos.extras');
    }

    // ---------- Paso 2: extras (M06) ----------

    public function extras(): View|RedirectResponse
    {
        if (! $this->tienePlatos()) {
            return redirect()->route('pedidos.platos');
        }

        $d = $this->carrito->datos();
        $pollo = Producto::with('categoria')->whereIn('id', array_keys($d['platos']))
            ->whereHas('categoria', fn ($q) => $q->where('nombre', 'Pollo'))->get();
        $porciones = Producto::whereHas('categoria', fn ($q) => $q->where('nombre', 'Extra'))
            ->where('nombre', '!=', PedidoCarrito::PURA_PAPA)->where('disponible', true)->orderBy('id')->get();

        return view('pedidos.extras', [
            'pollo'     => $pollo,
            'porciones' => $porciones,
            'recargo'   => Producto::where('nombre', PedidoCarrito::PURA_PAPA)->value('precio') ?? 1,
            'datos'     => $d,
            'calculo'   => $this->carrito->calcular(),
        ]);
    }

    public function guardarExtras(Request $request): RedirectResponse
    {
        if (! $this->tienePlatos()) {
            return redirect()->route('pedidos.platos');
        }

        $datos = $request->validate([
            'pura_papa'   => ['nullable', 'array'],
            'pura_papa.*' => ['integer', 'min:0', 'max:50'],
            'extras'      => ['nullable', 'array'],
            'extras.*'    => ['integer', 'min:0', 'max:20'],
        ]);

        $platos = $this->carrito->datos()['platos'];
        $puraPapa = collect($datos['pura_papa'] ?? [])
            ->map(fn ($n, $id) => min((int) $n, (int) ($platos[$id] ?? 0)))
            ->filter(fn ($n) => $n > 0)->all();

        $permitidos = Producto::whereHas('categoria', fn ($q) => $q->where('nombre', 'Extra'))
            ->where('nombre', '!=', PedidoCarrito::PURA_PAPA)->pluck('id')->all();
        $extras = collect($datos['extras'] ?? [])
            ->filter(fn ($n, $id) => $n > 0 && in_array((int) $id, $permitidos, true))
            ->mapWithKeys(fn ($n, $id) => [(int) $id => (int) $n])->all();

        $this->carrito->guardar(['pura_papa' => $puraPapa, 'extras' => $extras]);

        return redirect()->route('pedidos.canal');
    }

    // ---------- Paso 3: canal y tipo de entrega (M07) ----------

    public function canal(): View|RedirectResponse
    {
        if (! $this->tienePlatos()) {
            return redirect()->route('pedidos.platos');
        }

        return view('pedidos.canal', ['datos' => $this->carrito->datos()]);
    }

    public function guardarCanal(Request $request): RedirectResponse
    {
        if (! $this->tienePlatos()) {
            return redirect()->route('pedidos.platos');
        }

        $datos = $request->validate([
            'tipo_pedido'      => ['required', Rule::in(array_keys(Pedido::CANALES))],
            'tipo_entrega'     => ['required', Rule::in(array_keys(Pedido::ENTREGAS))],
            'cliente_nombre'   => ['nullable', 'string', 'max:100'],
            'cliente_telefono' => ['nullable', 'string', 'max:20'],
        ], [
            'tipo_pedido.required'  => 'Elija por qué canal llegó el pedido.',
            'tipo_entrega.required' => 'Elija el tipo de entrega.',
        ]);

        $this->carrito->guardar($datos + ['cliente_nombre' => null, 'cliente_telefono' => null]);

        return redirect()->route($datos['tipo_entrega'] === 'delivery' ? 'pedidos.delivery' : 'pedidos.resumen');
    }

    // ---------- Paso 4: barrio y lluvia (M08, M09) ----------

    public function delivery(): View|RedirectResponse
    {
        if (! $this->tienePlatos() || ! $this->carrito->esDelivery()) {
            return redirect()->route('pedidos.canal');
        }

        return view('pedidos.delivery', [
            'zonas'   => ZonaDelivery::where('activo', true)->orderBy('id')->get(),
            'datos'   => $this->carrito->datos(),
            'calculo' => $this->carrito->calcular(),
        ]);
    }

    public function guardarDelivery(Request $request): RedirectResponse
    {
        if (! $this->tienePlatos() || ! $this->carrito->esDelivery()) {
            return redirect()->route('pedidos.canal');
        }

        // Flujo alterno de CU-10: delivery sin barrio no continúa.
        $datos = $request->validate([
            'zona_id' => ['required', Rule::exists('zona_delivery', 'id')->where('activo', true)],
            'lluvia'  => ['nullable', 'boolean'],
        ], ['zona_id.required' => 'El pedido es delivery. Elija el barrio para calcular la tarifa de la moto antes de continuar.']);

        $this->carrito->guardar(['zona_id' => (int) $datos['zona_id'], 'lluvia' => (bool) ($datos['lluvia'] ?? false)]);

        return redirect()->route('pedidos.resumen');
    }

    // ---------- Resumen (M10) ----------

    public function resumen(): View|RedirectResponse
    {
        if ($redir = $this->pasoIncompleto()) {
            return $redir;
        }

        return view('pedidos.resumen', [
            'datos'   => $this->carrito->datos(),
            'calculo' => $this->carrito->calcular(),
            'fecha'   => Jornada::fechaTrabajo(),
        ]);
    }

    // ---------- Cobro (M11, M12) y confirmación (M13) ----------

    public function cobro(): View|RedirectResponse
    {
        if ($redir = $this->pasoIncompleto()) {
            return $redir;
        }

        return view('pedidos.cobro', [
            'calculo'  => $this->carrito->calcular(),
            'billetes' => self::BILLETES,
        ]);
    }

    public function guardarCobro(Request $request): RedirectResponse
    {
        if ($redir = $this->pasoIncompleto()) {
            return $redir;
        }

        $calculo = $this->carrito->calcular();
        $total = $calculo['total'];

        $datos = $request->validate([
            'metodo_pago'    => ['required', Rule::in(['efectivo', 'qr'])],
            'monto_recibido' => ['nullable', 'required_if:metodo_pago,efectivo', 'numeric', 'min:0', 'max:100000'],
        ], [
            'metodo_pago.required'        => 'Elija cómo paga el cliente.',
            'monto_recibido.required_if'  => 'Indique el billete que entrega el cliente.',
        ]);

        if ($datos['metodo_pago'] === 'efectivo' && (float) $datos['monto_recibido'] < $total) {
            return back()->withInput()->withErrors(['monto_recibido' => 'El billete no alcanza para cubrir el total de Bs ' . dinero($total) . '.']);
        }

        $d = $this->carrito->datos();
        $ahora = now();
        $efectivo = $datos['metodo_pago'] === 'efectivo';

        $pedido = DB::transaction(function () use ($d, $calculo, $datos, $ahora, $efectivo, $total, $request) {
            $pedido = Pedido::create([
                'usuario_id'        => $request->user()->id,
                'cliente_nombre'    => $d['cliente_nombre'] ?? null,
                'cliente_telefono'  => $d['cliente_telefono'] ?? null,
                'tipo_pedido'       => $d['tipo_pedido'],
                'tipo_entrega'      => $d['tipo_entrega'],
                'zona_delivery_id'  => $calculo['zona']?->id,
                'hay_lluvia'        => $calculo['recargo'] > 0,
                'costo_delivery'    => $calculo['costo_delivery'],
                'pagado'            => true,
                'metodo_pago'       => $datos['metodo_pago'],
                'fecha_hora_pago'   => $ahora,
                'monto_recibido'    => $efectivo ? $datos['monto_recibido'] : null,
                'cambio'            => $efectivo ? (float) $datos['monto_recibido'] - $total : null,
                'estado'            => 'pendiente',
                'subtotal'          => $calculo['subtotal'],
                'total'             => $total,
                'fecha_trabajo'     => Jornada::fechaTrabajo($ahora)->toDateString(),
                'fecha_hora_pedido' => $ahora,
            ]);

            foreach ($calculo['lineas'] as $l) {
                DetallePedido::create([
                    'pedido_id'       => $pedido->id,
                    'producto_id'     => $l['producto_id'],
                    'cantidad'        => $l['cantidad'],
                    'pura_papa'       => $l['pura_papa'],
                    'precio_unitario' => $l['precio_unitario'],
                    'subtotal'        => $l['subtotal'],
                ]);
            }

            return $pedido;
        });

        $this->carrito->vaciar();

        return redirect()->route('pedidos.registrado', $pedido);
    }

    public function registrado(Pedido $pedido): View
    {
        $pedido->load('zona');

        return view('pedidos.registrado', compact('pedido'));
    }

    // ---------- Utilidades ----------

    private function tienePlatos(): bool
    {
        return ! empty($this->carrito->datos()['platos']);
    }

    /** Revisa que el pedido tenga platos, canal y (si es delivery) barrio; si no, manda al paso que falta. */
    private function pasoIncompleto(): ?RedirectResponse
    {
        $d = $this->carrito->datos();
        if (empty($d['platos'])) {
            return redirect()->route('pedidos.platos');
        }
        if (empty($d['tipo_pedido']) || empty($d['tipo_entrega'])) {
            return redirect()->route('pedidos.canal');
        }
        if ($d['tipo_entrega'] === 'delivery' && empty($d['zona_id'])) {
            return redirect()->route('pedidos.delivery')->withErrors(['zona_id' => 'El pedido es delivery. Elija el barrio para calcular la tarifa de la moto antes de continuar.']);
        }

        return null;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PedidoResource;
use App\Models\ArqueoCaja;
use App\Models\BilleteRecibido;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\Arroz;
use App\Services\Caja;
use App\Services\CalculadoraPedido;
use App\Services\Jornada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pedido, cobro, entrega y anulación para la app de la cajera (CU-10, CU-11, CU-12 y CU-13 paso 3).
 * La app arma el pedido en pantalla, pide el cálculo y al final lo envía junto con el cobro.
 */
class PedidoController extends Controller
{
    public function __construct(private CalculadoraPedido $calculadora)
    {
    }

    /** Resumen del pedido (M10): líneas, subtotal, tarifa de moto, lluvia y total. No guarda nada. */
    public function calcular(Request $request): JsonResponse
    {
        $datos = $request->validate($this->reglas(false), $this->mensajes());
        $this->revisarProductos($datos);

        return response()->json($this->calculoJson($this->calculadora->calcular($datos)) + ['fecha_trabajo' => Jornada::fechaTrabajo()->toDateString()]);
    }

    /**
     * Registra y cobra el pedido (M11, M12 y M33). Queda en estado "pendiente" y entra a la cola de cocina.
     * Sin una caja abierta no se registra ninguna venta (SCRUM-41).
     */
    public function guardar(Request $request): JsonResponse
    {
        if (! ArqueoCaja::abierta()) {
            return $this->cajaCerrada();
        }

        $datos = $request->validate($this->reglas(true), $this->mensajes());
        $this->revisarProductos($datos);

        $calculo = $this->calculadora->calcular($datos);
        $billetes = $datos['metodo_pago'] === 'efectivo' ? $this->billetes($datos) : [];
        $cobro = $this->cobro($datos, (float) $calculo['total'], $billetes);

        // Con el candado la venta no puede colarse mientras otra persona está cerrando la caja.
        $pedido = Caja::conCandado(function () use ($datos, $calculo, $cobro, $billetes, $request) {
            $caja = ArqueoCaja::abierta();
            if (! $caja) {
                return null;
            }

            return DB::transaction(function () use ($datos, $calculo, $cobro, $billetes, $caja, $request) {
                $ahora = now();
                $pedido = Pedido::create($cobro + [
                    'usuario_id'        => $request->user()->id,
                    'arqueo_caja_id'    => $caja->id,
                    'cliente_nombre'    => $datos['cliente_nombre'] ?? null,
                    'cliente_telefono'  => $datos['cliente_telefono'] ?? null,
                    'tipo_pedido'       => $datos['tipo_pedido'],
                    'tipo_entrega'      => $datos['tipo_entrega'],
                    'zona_delivery_id'  => $calculo['zona']?->id,
                    'hay_lluvia'        => $calculo['recargo'] > 0,
                    'costo_delivery'    => $calculo['costo_delivery'],
                    'pagado'            => true,
                    'fecha_hora_pago'   => $ahora,
                    'estado'            => 'pendiente',
                    'tiempo_espera_min' => Arroz::esperaMin(),     // 30 min si cocina marcó el arroz agotado (SCRUM-34)
                    'subtotal'          => $calculo['subtotal'],
                    'total'             => $calculo['total'],
                    'fecha_trabajo'     => $caja->fecha_trabajo->toDateString(),
                    'fecha_hora_pedido' => $ahora,
                ]);

                foreach ($calculo['lineas'] as $l) {
                    DetallePedido::create([
                        'pedido_id'       => $pedido->id,
                        'producto_id'     => $l['producto_id'],
                        'cantidad'        => $l['cantidad'],
                        'pura_papa'       => $l['pura_papa'],
                        'puro_arroz'      => $l['puro_arroz'],
                        'precio_unitario' => $l['precio_unitario'],
                        'subtotal'        => $l['subtotal'],
                    ]);
                }

                foreach ($billetes as $centavos => $cantidad) {
                    BilleteRecibido::create(['pedido_id' => $pedido->id, 'denominacion' => $centavos / 100, 'cantidad' => $cantidad]);
                }

                return $pedido;
            });
        });

        if (! $pedido) {
            return $this->cajaCerrada();
        }

        return (new PedidoResource($pedido->load(['detalles.producto', 'zona', 'billetes'])))->response()->setStatusCode(201);
    }

    /**
     * Montos del cobro según el método. El sistema no procesa dinero: solo registra cuánto fue en efectivo y cuánto por QR.
     */
    private function cobro(array $datos, float $total, array $billetes): array
    {
        $metodo = $datos['metodo_pago'];

        if ($metodo === 'efectivo') {
            // Lo recibido sale de los billetes y monedas marcados (en centavos, para no tener errores de redondeo).
            $centavos = 0;
            foreach ($billetes as $denominacion => $cantidad) {
                $centavos += $denominacion * $cantidad;
            }
            $faltan = (int) round($total * 100) - $centavos;
            if ($faltan > 0) {
                throw ValidationException::withMessages(['billetes' => 'No alcanza: faltan Bs ' . dinero($faltan / 100) . ' para cubrir el total de Bs ' . dinero($total) . '.']);
            }
            $recibido = $centavos / 100;

            return ['metodo_pago' => $metodo, 'monto_efectivo' => $total, 'monto_qr' => 0, 'monto_recibido' => $recibido, 'cambio' => round($recibido - $total, 2)];
        }

        if ($metodo === 'qr') {
            return ['metodo_pago' => $metodo, 'monto_efectivo' => 0, 'monto_qr' => $total, 'monto_recibido' => null, 'cambio' => null];
        }

        // Mixto (SCRUM-42): se escribe solo el efectivo y el resto va por QR.
        $efectivo = round((float) $datos['monto_efectivo'], 2);
        if ($efectivo <= 0 || $efectivo >= $total) {
            throw ValidationException::withMessages([
                'monto_efectivo' => 'En un pago mixto el efectivo debe ser mayor que Bs 0 y menor que el total (Bs ' . dinero($total) . ').',
            ]);
        }

        // Con otros centavos la caja no podría cuadrar: no hay monedas para contarlos (SCRUM-56).
        if (((int) round($efectivo * 100)) % 50 !== 0) {
            throw ValidationException::withMessages(['monto_efectivo' => 'El efectivo debe ser en bolivianos enteros o con Bs 0,50.']);
        }

        return ['metodo_pago' => $metodo, 'monto_efectivo' => $efectivo, 'monto_qr' => round($total - $efectivo, 2), 'monto_recibido' => null, 'cambio' => null];
    }

    /** {"5000": 1, "2000": 2} -> [5000 => 1, 2000 => 2], sin las denominaciones en cero. */
    private function billetes(array $datos): array
    {
        $marcados = [];
        foreach (Caja::DENOMINACIONES as $d) {
            $cantidad = (int) ($datos['billetes'][$d] ?? 0);
            if ($cantidad > 0) {
                $marcados[$d] = $cantidad;
            }
        }

        if (! $marcados) {
            throw ValidationException::withMessages(['billetes' => 'Marque los billetes y monedas que entrega el cliente.']);
        }

        return $marcados;
    }

    private function cajaCerrada(): JsonResponse
    {
        return response()->json(['message' => 'Caja cerrada: abra la caja antes de registrar una venta.', 'codigo' => 'caja_cerrada'], 409);
    }

    /** Pedidos de la jornada (M14), con filtro opcional por estado. */
    public function index(Request $request): JsonResponse
    {
        $estado = $request->query('estado');
        $fecha = Jornada::fechaTrabajo()->toDateString();

        $pedidos = Pedido::with('zona')->where('fecha_trabajo', $fecha)
            ->when(array_key_exists($estado ?? '', Pedido::ESTADOS), fn ($q) => $q->where('estado', $estado))
            ->orderByDesc('id')->get();

        return response()->json(['fecha_trabajo' => $fecha, 'pedidos' => PedidoResource::collection($pedidos)->resolve()]);
    }

    /** Detalle (M15). Lo usan la cajera y también cocina. */
    public function mostrar(Pedido $pedido): PedidoResource
    {
        return new PedidoResource($pedido->load(['detalles.producto', 'zona', 'billetes']));
    }

    /** La cajera entrega al cliente o al motoquero: solo si cocina ya lo marcó listo. */
    public function entregar(Pedido $pedido): JsonResponse
    {
        if ($pedido->estado !== 'listo') {
            return response()->json(['message' => 'Solo se puede entregar un pedido que cocina ya marcó como listo.'], 422);
        }

        $pedido->update(['estado' => 'entregado', 'fecha_hora_entregado' => now()]);

        return (new PedidoResource($pedido->load(['detalles.producto', 'zona', 'billetes'])))->response();
    }

    /**
     * Anula un pedido que todavía no se prepara (SCRUM-36 y 46, RF-02.5): queda "anulado", deja de sumar en la caja y
     * la cajera devuelve el dinero al cliente por el mismo medio con que pagó. Iniciada la preparación no se anula.
     */
    public function anular(Pedido $pedido): JsonResponse
    {
        // Con el candado no se puede anular mientras alguien está cerrando la caja.
        $motivo = Caja::conCandado(function () use ($pedido) {
            $pedido->refresh();
            if ($pedido->estado === 'pendiente' && $pedido->arqueo && $pedido->arqueo->estado !== ArqueoCaja::ABIERTA) {
                return 'La caja N° ' . $pedido->arqueo_caja_id . ' en la que se cobró ya se cerró: el pedido no se puede anular.';
            }

            // Solo cambia si sigue pendiente en este instante: cocina puede estar iniciándolo.
            $anulado = Pedido::whereKey($pedido->id)->where('estado', 'pendiente')->update(['estado' => 'anulado']);
            $pedido->refresh();

            return $anulado ? null : match ($pedido->estado) {
                'en_preparacion' => 'El pedido N° ' . $pedido->id . ' ya está en preparación: desde este momento no se anula ni hay devolución.',
                'anulado'        => 'El pedido N° ' . $pedido->id . ' ya está anulado.',
                default          => 'El pedido N° ' . $pedido->id . ' ya fue preparado: no se anula ni hay devolución.',
            };
        });

        if ($motivo !== null) {
            return response()->json(['message' => $motivo], 422);
        }

        return (new PedidoResource($pedido->load(['detalles.producto', 'zona', 'billetes'])))->response();
    }

    // ---------- Utilidades ----------

    private function reglas(bool $cobro): array
    {
        $producto = Rule::exists('producto', 'id')->where('disponible', true)->whereNull('deleted_at');

        return [
            'platos'                => ['required', 'array', 'min:1'],
            'platos.*.producto_id'  => ['required', 'integer', $producto],
            'platos.*.cantidad'     => ['required', 'integer', 'min:1', 'max:50'],
            'platos.*.pura_papa'    => ['nullable', 'integer', 'min:0', 'max:50'],
            'platos.*.puro_arroz'   => ['nullable', 'integer', 'min:0', 'max:50'],
            'extras'                => ['nullable', 'array'],
            'extras.*.producto_id'  => ['required', 'integer', $producto],
            'extras.*.cantidad'     => ['required', 'integer', 'min:1', 'max:20'],
            'tipo_pedido'           => [$cobro ? 'required' : 'nullable', Rule::in(array_keys(Pedido::CANALES))],
            'tipo_entrega'          => ['required', Rule::in(array_keys(Pedido::ENTREGAS))],
            'cliente_nombre'        => ['nullable', 'string', 'max:100'],
            'cliente_telefono'      => ['nullable', 'string', 'max:20'],
            // Flujo alterno de CU-10: delivery sin barrio no continúa.
            'zona_id'               => ['nullable', 'required_if:tipo_entrega,delivery', Rule::exists('zona_delivery', 'id')->where('activo', true)->whereNull('deleted_at')],
            'lluvia'                => ['nullable', 'boolean'],
            'metodo_pago'           => $cobro ? ['required', Rule::in(array_keys(Pedido::METODOS))] : ['prohibited'],
            // SCRUM-48: en efectivo se marca la cantidad de cada billete o moneda, con la denominación en centavos.
            'billetes'              => $cobro ? ['nullable', 'required_if:metodo_pago,efectivo', 'array:' . implode(',', Caja::DENOMINACIONES)] : ['prohibited'],
            'billetes.*'            => ['nullable', 'integer', 'min:0', 'max:100'],
            'monto_efectivo'        => $cobro ? ['nullable', 'required_if:metodo_pago,mixto', 'numeric', 'min:0', 'max:100000'] : ['prohibited'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'platos.required'             => 'Toque al menos un plato para continuar.',
            'platos.min'                  => 'Toque al menos un plato para continuar.',
            'platos.*.producto_id.exists' => 'Uno de los productos ya no está en el menú. Vuelva a armar el pedido.',
            'extras.*.producto_id.exists' => 'Uno de los extras ya no está en el menú. Vuelva a armar el pedido.',
            'tipo_pedido.required'        => 'Elija por qué canal llegó el pedido.',
            'tipo_entrega.required'       => 'Elija el tipo de entrega.',
            'zona_id.required_if'         => 'El pedido es delivery. Elija el barrio para calcular la tarifa de la moto antes de continuar.',
            'metodo_pago.required'        => 'Elija cómo paga el cliente.',
            'billetes.required_if'        => 'Marque los billetes y monedas que entrega el cliente.',
            'billetes.array'              => 'Hay un billete o moneda que no existe.',
            'billetes.*.integer'          => 'Las cantidades deben ser números enteros.',
            'billetes.*.min'              => 'Las cantidades no pueden ser negativas.',
            'billetes.*.max'              => 'La cantidad de billetes es demasiado grande.',
            'monto_efectivo.required_if'  => 'Indique cuánto entrega el cliente en efectivo.',
        ];
    }

    /** Los platos deben ser Pollo/Hamburguesa/Salchipapa y los extras de la categoría Extra (sin los recargos sueltos). */
    private function revisarProductos(array $datos): void
    {
        $categorias = Producto::with('categoria')->get()->keyBy('id');
        $errores = [];

        foreach ($datos['platos'] as $i => $p) {
            if (! in_array($categorias[$p['producto_id']]->categoria->nombre, ['Pollo', 'Hamburguesa', 'Salchipapa'], true)) {
                $errores["platos.$i.producto_id"] = 'Ese producto no es un plato.';
            }
            foreach (['pura_papa' => CalculadoraPedido::PURA_PAPA, 'puro_arroz' => CalculadoraPedido::PURO_ARROZ] as $campo => $recargo) {
                if (($p[$campo] ?? 0) > 0 && CalculadoraPedido::recargo($recargo) === null) {
                    $errores["platos.$i.$campo"] = ($campo === 'pura_papa' ? 'Pura papa' : 'Puro arroz') . ' ya no está en el menú. Vuelva a armar el pedido.';
                }
            }
        }
        foreach ($datos['extras'] ?? [] as $i => $e) {
            $p = $categorias[$e['producto_id']];
            if ($p->categoria->nombre !== 'Extra' || in_array($p->nombre, CalculadoraPedido::RECARGOS, true)) {
                $errores["extras.$i.producto_id"] = 'Ese producto no es un extra.';
            }
        }

        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
    }

    private function calculoJson(array $c): array
    {
        return [
            'lineas'         => $c['lineas'],
            'subtotal'       => $c['subtotal'],
            'zona'           => $c['zona']?->nombre,
            'tarifa'         => $c['tarifa'],
            'recargo_lluvia' => $c['recargo'],
            'costo_delivery' => $c['costo_delivery'],
            'total'          => $c['total'],
        ];
    }
}

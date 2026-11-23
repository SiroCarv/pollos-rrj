<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PedidoResource;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\CalculadoraPedido;
use App\Services\Jornada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pedido, cobro y entrega para la app de la cajera (CU-10, CU-11 y CU-13 paso 3).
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

    /** Registra y cobra el pedido (M11 a M13). Queda en estado "pendiente" y entra a la cola de cocina. */
    public function guardar(Request $request): JsonResponse
    {
        $datos = $request->validate($this->reglas(true), $this->mensajes());
        $this->revisarProductos($datos);

        $calculo = $this->calculadora->calcular($datos);
        $total = $calculo['total'];
        $efectivo = $datos['metodo_pago'] === 'efectivo';

        if ($efectivo && (float) $datos['monto_recibido'] < $total) {
            throw ValidationException::withMessages(['monto_recibido' => 'El billete no alcanza para cubrir el total de Bs ' . dinero($total) . '.']);
        }

        $ahora = now();
        $pedido = DB::transaction(function () use ($datos, $calculo, $ahora, $efectivo, $total, $request) {
            $pedido = Pedido::create([
                'usuario_id'        => $request->user()->id,
                'cliente_nombre'    => $datos['cliente_nombre'] ?? null,
                'cliente_telefono'  => $datos['cliente_telefono'] ?? null,
                'tipo_pedido'       => $datos['tipo_pedido'],
                'tipo_entrega'      => $datos['tipo_entrega'],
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

        return (new PedidoResource($pedido->load(['detalles.producto', 'zona'])))->response()->setStatusCode(201);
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
        return new PedidoResource($pedido->load(['detalles.producto', 'zona']));
    }

    /** La cajera entrega al cliente o al motoquero: solo si cocina ya lo marcó listo. */
    public function entregar(Pedido $pedido): JsonResponse
    {
        if ($pedido->estado !== 'listo') {
            return response()->json(['message' => 'Solo se puede entregar un pedido que cocina ya marcó como listo.'], 422);
        }

        $pedido->update(['estado' => 'entregado', 'fecha_hora_entregado' => now()]);

        return (new PedidoResource($pedido->load(['detalles.producto', 'zona'])))->response();
    }

    // ---------- Utilidades ----------

    private function reglas(bool $cobro): array
    {
        $producto = Rule::exists('producto', 'id')->where('disponible', true);

        return [
            'platos'                => ['required', 'array', 'min:1'],
            'platos.*.producto_id'  => ['required', 'integer', $producto],
            'platos.*.cantidad'     => ['required', 'integer', 'min:1', 'max:50'],
            'platos.*.pura_papa'    => ['nullable', 'integer', 'min:0', 'max:50'],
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
            'metodo_pago'           => $cobro ? ['required', Rule::in(['efectivo', 'qr'])] : ['prohibited'],
            'monto_recibido'        => $cobro ? ['nullable', 'required_if:metodo_pago,efectivo', 'numeric', 'min:0', 'max:100000'] : ['prohibited'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'platos.required'             => 'Toque al menos un plato para continuar.',
            'platos.min'                  => 'Toque al menos un plato para continuar.',
            'tipo_pedido.required'        => 'Elija por qué canal llegó el pedido.',
            'tipo_entrega.required'       => 'Elija el tipo de entrega.',
            'zona_id.required_if'         => 'El pedido es delivery. Elija el barrio para calcular la tarifa de la moto antes de continuar.',
            'metodo_pago.required'        => 'Elija cómo paga el cliente.',
            'monto_recibido.required_if'  => 'Indique el billete que entrega el cliente.',
        ];
    }

    /** Los platos deben ser Pollo/Hamburguesa/Salchipapa y los extras de la categoría Extra (sin la pura papa suelta). */
    private function revisarProductos(array $datos): void
    {
        $categorias = Producto::with('categoria')->get()->keyBy('id');
        $errores = [];

        foreach ($datos['platos'] as $i => $p) {
            if (! in_array($categorias[$p['producto_id']]->categoria->nombre, ['Pollo', 'Hamburguesa', 'Salchipapa'], true)) {
                $errores["platos.$i.producto_id"] = 'Ese producto no es un plato.';
            }
        }
        foreach ($datos['extras'] ?? [] as $i => $e) {
            $p = $categorias[$e['producto_id']];
            if ($p->categoria->nombre !== 'Extra' || $p->nombre === CalculadoraPedido::PURA_PAPA) {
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

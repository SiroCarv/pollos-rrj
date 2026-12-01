<?php

namespace App\Http\Controllers;

use App\Models\CategoriaProducto;
use App\Models\Producto;
use App\Models\ZonaDelivery;
use App\Services\CalculadoraPedido;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menú y tarifas (W07, W08 y W24; CU-05, RF-07.1): la propietaria agrega ítems (SCRUM-55), modifica sus nombres,
 * precios y estado (SCRUM-35) y los elimina. En la misma página están las zonas de delivery con sus tarifas (ZonaController).
 * Los cambios se aplican a los pedidos nuevos: cada pedido guardó el precio que se cobró.
 */
class MenuController extends Controller
{
    public function index(Request $request): View
    {
        return view('menu.index', ZonaController::lista($request) + [
            'productos' => Producto::with('categoria')->orderBy('id')->get(),
        ]);
    }

    public function crear(): View
    {
        return $this->formulario(new Producto(['disponible' => true]));
    }

    public function guardar(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        // Volver a crear un recargo eliminado devuelve la opción al tomar pedidos.
        foreach (CalculadoraPedido::RECARGOS as $recargo) {
            if (ZonaDelivery::normalizar($datos['nombre']) === ZonaDelivery::normalizar($recargo)) {
                $datos = ['nombre' => $recargo, 'categoria_id' => CategoriaProducto::where('nombre', 'Extra')->value('id'), 'disponible' => true] + $datos;
            }
        }
        $producto = Producto::create($datos);

        return redirect()->route('menu.index')->with('ok', $producto->nombre . ' agregado al menú.');
    }

    public function editar(Producto $producto): View
    {
        return $this->formulario($producto);
    }

    public function actualizar(Request $request, Producto $producto): RedirectResponse
    {
        $producto->update($this->validar($request, $producto));

        return redirect()->route('menu.index')->with('ok', $producto->nombre . ' actualizado. El cambio aplica a los pedidos nuevos.');
    }

    /** El ítem deja de ofrecerse y sale de la lista; los pedidos anteriores lo conservan. Sin su recargo, la opción no se ofrece. */
    public function eliminar(Producto $producto): RedirectResponse
    {
        $producto->delete();

        return redirect()->route('menu.index')->with('ok', $producto->nombre . ' eliminado del menú. Los pedidos anteriores lo conservan.');
    }

    private function formulario(Producto $producto): View
    {
        return view('menu.formulario', [
            'producto'   => $producto,
            'categorias' => CategoriaProducto::orderBy('id')->get(),
            'esRecargo'  => $this->esRecargo($producto),
        ]);
    }

    /** "Pura papa (recargo)" y "Puro arroz (recargo)": el sistema los busca por su nombre, solo se cambia el precio. */
    private function esRecargo(Producto $producto): bool
    {
        return $producto->exists && in_array($producto->nombre, CalculadoraPedido::RECARGOS, true);
    }

    private function validar(Request $request, ?Producto $producto = null): array
    {
        $reglas = [
            // En bolivianos enteros o con Bs 0,50: con otros centavos la caja no podría cuadrar (SCRUM-56).
            'precio' => ['required', 'numeric', 'gt:0', 'max:1000', 'multiple_of:0.5'],
        ];
        if (! $producto || ! $this->esRecargo($producto)) {
            $request->merge(['nombre' => Str::squish((string) $request->input('nombre'))]);
            $reglas += [
                'nombre'       => ['required', 'string', 'max:80', $this->nombreLibre($producto)],
                'categoria_id' => ['required', Rule::exists('categoria_producto', 'id')],
            ];
        }

        $datos = $request->validate($reglas, [
            'nombre.required'       => 'Escriba el nombre del ítem.',
            'nombre.max'            => 'El nombre es demasiado largo.',
            'categoria_id.required' => 'Elija la categoría.',
            'categoria_id.exists'   => 'Esa categoría no existe.',
            'precio.required'       => 'Indique el precio en bolivianos.',
            'precio.numeric'        => 'El precio debe ser un número.',
            'precio.gt'             => 'El precio debe ser mayor que cero.',
            'precio.max'            => 'El precio es demasiado grande.',
            'precio.multiple_of'    => 'El precio debe ser en bolivianos enteros o con Bs 0,50.',
        ]);

        return $producto && $this->esRecargo($producto) ? $datos : $datos + ['disponible' => $request->boolean('disponible')];
    }

    /** No se admiten dos ítems con el mismo nombre, sin importar mayúsculas ni tildes. */
    private function nombreLibre(?Producto $producto): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallo) use ($producto) {
            $nuevo = ZonaDelivery::normalizar((string) $valor);
            $repetido = Producto::when($producto, fn ($q) => $q->whereKeyNot($producto->id))->pluck('nombre')
                ->contains(fn (string $nombre) => ZonaDelivery::normalizar($nombre) === $nuevo);
            if ($repetido) {
                $fallo('Ya existe un ítem con ese nombre.');
            }
        };
    }
}

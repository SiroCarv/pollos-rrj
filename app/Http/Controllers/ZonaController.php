<?php

namespace App\Http\Controllers;

use App\Models\ZonaDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Zonas de delivery (W07, W14, W15 y W16; SCRUM-40, RF-04.3): la propietaria agrega, edita y elimina barrios
 * con su tarifa de moto. El cambio se aplica solo a los pedidos nuevos; los anteriores conservan su tarifa.
 */
class ZonaController extends Controller
{
    /**
     * Lista en el orden en que se registraron las zonas, con búsqueda por parte del nombre.
     * El botón de la página la ordena por barrio de la A a la Z o de la Z a la A (SCRUM-50): ?orden=az o ?orden=za.
     * Las filas que no coinciden van ocultas: así el filtro de la página puede volver a mostrarlas al borrar la búsqueda.
     */
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $termino = ZonaDelivery::normalizar($buscar);
        $orden = in_array($request->query('orden'), ['az', 'za'], true) ? $request->query('orden') : null;

        $zonas = ZonaDelivery::orderBy('id')->get();
        if ($orden !== null) {
            $zonas = ZonaDelivery::porNombre($zonas);
            $zonas = $orden === 'za' ? $zonas->reverse()->values() : $zonas;
        }
        $coinciden = $zonas->filter(fn (ZonaDelivery $z) => $termino === '' || str_contains(ZonaDelivery::normalizar($z->nombre), $termino))
            ->pluck('id')->all();

        return view('zonas.index', compact('zonas', 'buscar', 'orden', 'coinciden'));
    }

    public function crear(): View
    {
        return view('zonas.formulario', ['zona' => new ZonaDelivery(['tarifa_base' => null, 'recargo_lluvia' => 1, 'activo' => true])]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $zona = ZonaDelivery::create($this->validar($request));

        return redirect()->route('zonas.index')->with('ok', 'Zona ' . $zona->nombre . ' agregada.');
    }

    public function editar(ZonaDelivery $zona): View
    {
        return view('zonas.formulario', compact('zona'));
    }

    public function actualizar(Request $request, ZonaDelivery $zona): RedirectResponse
    {
        $zona->update($this->validar($request, $zona));

        return redirect()->route('zonas.index')->with('ok', 'Zona ' . $zona->nombre . ' actualizada. El cambio aplica a los pedidos nuevos.');
    }

    /** W16: pide confirmación antes de eliminar. */
    public function confirmarEliminar(ZonaDelivery $zona): View
    {
        return view('zonas.eliminar', compact('zona'));
    }

    /** Baja lógica (W16): la zona se desactiva y deja de ofrecerse en los pedidos nuevos; no se borra, así el historial no se pierde. */
    public function eliminar(ZonaDelivery $zona): RedirectResponse
    {
        $zona->update(['activo' => false]);
        $zona->delete();

        return redirect()->route('zonas.index')->with('ok', 'Zona ' . $zona->nombre . ' eliminada. Los pedidos anteriores conservan su tarifa.');
    }

    private function validar(Request $request, ?ZonaDelivery $zona = null): array
    {
        $datos = $request->validate([
            // No puede quedar vacío ni repetirse (entre las zonas que no se eliminaron).
            'nombre'         => ['required', 'string', 'max:50', Rule::unique('zona_delivery', 'nombre')->whereNull('deleted_at')->ignore($zona?->id)],
            'tarifa_base'    => ['required', 'numeric', 'gt:0', 'max:200'],
            'recargo_lluvia' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ], [
            'nombre.required'      => 'Escriba el nombre del barrio.',
            'nombre.unique'        => 'Ya existe una zona con ese nombre.',
            'tarifa_base.required' => 'Indique la tarifa de la moto en bolivianos.',
            'tarifa_base.numeric'  => 'La tarifa debe ser un número.',
            'tarifa_base.gt'       => 'La tarifa de la moto debe ser mayor a cero.',
            'recargo_lluvia.numeric' => 'El recargo por lluvia debe ser un número.',
        ]);

        return [
            'nombre'         => trim($datos['nombre']),
            'tarifa_base'    => $datos['tarifa_base'],
            'recargo_lluvia' => $datos['recargo_lluvia'] ?? 1,
            'activo'         => $request->boolean('activo'),
        ];
    }
}

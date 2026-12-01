<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use App\Models\ZonaDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Roles y módulos (W22; CU-02, SCRUM-49, RF-01.6): la propietaria crea roles, elige a qué módulos entra cada uno,
 * los cambia y elimina los que creó y no tienen usuarios. Propietaria, cajera y cocina no cambian ni se eliminan.
 */
class RolController extends Controller
{
    public function index(): View
    {
        return view('roles.index', [
            'roles'   => Rol::with('modulos')->withCount('usuarios')->orderBy('id')->get(),
            'editado' => null,
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $request->merge(['nombre' => Str::squish((string) $request->input('nombre'))]);
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:30', function (string $atributo, mixed $valor, \Closure $fallo) {
                // Sin importar mayúsculas ni tildes.
                $nuevo = ZonaDelivery::normalizar((string) $valor);
                if (Rol::pluck('nombre')->contains(fn (string $n) => ZonaDelivery::normalizar($n) === $nuevo)) {
                    $fallo('Ya existe un rol con ese nombre.');
                }
            }],
        ] + $this->reglasModulos(), $this->mensajes());

        $rol = DB::transaction(function () use ($datos) {
            $rol = Rol::create(['nombre' => $datos['nombre'], 'es_base' => false]);
            $rol->guardarModulos($datos['modulos']);

            return $rol;
        });

        return redirect()->route('roles.index')->with('ok', 'Rol ' . $rol->nombre . ' creado. Ya se puede asignar y pedir al registrarse.');
    }

    public function editar(Rol $rol): View|RedirectResponse
    {
        if ($rol->es_base) {
            return $this->esBase($rol);
        }

        return view('roles.index', [
            'roles'   => Rol::with('modulos')->withCount('usuarios')->orderBy('id')->get(),
            'editado' => $rol,
        ]);
    }

    /** Cambia los módulos del rol: se aplica de inmediato a todos sus usuarios. */
    public function actualizar(Request $request, Rol $rol): RedirectResponse
    {
        if ($rol->es_base) {
            return $this->esBase($rol);
        }

        $datos = $request->validate($this->reglasModulos(), $this->mensajes());
        DB::transaction(fn () => $rol->guardarModulos($datos['modulos']));

        return redirect()->route('roles.index')->with('ok', 'Módulos del rol ' . $rol->nombre . ' guardados.');
    }

    public function eliminar(Rol $rol): RedirectResponse
    {
        if ($rol->es_base) {
            return redirect()->route('roles.index')->withErrors(['rol' => 'El rol ' . $rol->nombre . ' es base: no se puede eliminar.']);
        }
        if ($rol->usuarios()->exists()) {
            return redirect()->route('roles.index')->withErrors(['rol' => 'El rol ' . $rol->nombre . ' tiene usuarios asignados: quíteles el rol antes de eliminarlo.']);
        }
        if (Usuario::where('rol_solicitado_id', $rol->id)->where('estado', Usuario::PENDIENTE)->exists()) {
            return redirect()->route('roles.index')->withErrors(['rol' => 'Hay una solicitud de registro pendiente con el rol ' . $rol->nombre . ': apruébela o recházela antes.']);
        }

        $rol->delete();

        return redirect()->route('roles.index')->with('ok', 'Rol ' . $rol->nombre . ' eliminado.');
    }

    private function esBase(Rol $rol): RedirectResponse
    {
        return redirect()->route('roles.index')->withErrors(['rol' => 'El rol ' . $rol->nombre . ' es base: sus módulos no se cambian.']);
    }

    private function reglasModulos(): array
    {
        return [
            'modulos'   => ['required', 'array', 'min:1'],
            'modulos.*' => [Rule::in(array_keys(Rol::MODULOS))],
        ];
    }

    private function mensajes(): array
    {
        return [
            'nombre.required'  => 'Escriba el nombre del rol.',
            'nombre.min'       => 'El nombre del rol debe tener al menos 3 caracteres.',
            'nombre.max'       => 'El nombre del rol puede tener hasta 30 caracteres.',
            'modulos.required' => 'Marque al menos un módulo.',
            'modulos.min'      => 'Marque al menos un módulo.',
            'modulos.*.in'     => 'Ese módulo no existe.',
        ];
    }
}

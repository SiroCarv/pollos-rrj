<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pantalla principal tras el login: muestra solo los módulos que corresponden a los roles del usuario.
 * Solo contiene el panel web de administración (la propietaria). Los flujos de la cajera y de cocina
 * (pedido, cobro, cola de cocina, caja y arqueo) viven en la app Kotlin y usan la API de routes/api.php.
 */
class PanelController extends Controller
{
    /**
     * Módulos del panel web: solo los que piden las historias de los Sprints 1 a 3.
     */
    private const MODULOS = [
        ['titulo' => 'Zonas de delivery', 'detalle' => 'Barrios y tarifa de la moto: agregar, editar y eliminar zonas.',                              'roles' => ['Propietaria'], 'ruta' => 'zonas.index'],
        ['titulo' => 'Usuarios y roles',  'detalle' => 'Roles de propietaria, cajera y cocina; aprobación de cuentas nuevas.',                           'roles' => ['Propietaria'], 'ruta' => 'usuarios.index'],
    ];

    /** "/" lleva al panel si hay sesión, o al login si no. */
    public function inicio(): RedirectResponse
    {
        return Auth::check() ? redirect()->route('panel') : redirect()->route('login');
    }

    public function mostrar(): View
    {
        $usuario = Auth::user();
        $roles = $usuario->roles()->orderBy('rol.id')->pluck('nombre');

        $modulos = collect(self::MODULOS)
            ->filter(fn (array $m) => $roles->intersect($m['roles'])->isNotEmpty())
            ->values();

        $soloApp = $modulos->isEmpty();

        return view('panel', compact('usuario', 'roles', 'modulos', 'soloApp'));
    }
}

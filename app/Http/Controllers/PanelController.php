<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pantalla principal tras el login: muestra solo los módulos que corresponden a los roles del usuario.
 * El panel web es para la caja y la administración. Los pedidos, el cobro, la cocina y el cierre de caja
 * viven en la app Kotlin y usan la API de routes/api.php.
 */
class PanelController extends Controller
{
    /**
     * Módulos del panel web (los usan la pantalla principal y el menú lateral).
     * Solo están los que piden las historias de los Sprints 1 a 4.
     */
    public const MODULOS = [
        ['titulo' => 'Caja',              'detalle' => 'Abrir la caja contando billetes y monedas.',                          'roles' => ['Cajera', 'Propietaria'], 'ruta' => 'caja.index',     'patron' => 'caja.*',     'dibujo' => 'caja'],
        ['titulo' => 'Platos más vendidos', 'detalle' => 'Cuánto pollo, salchipapa y hamburguesa se vendió en cada fecha.',  'roles' => ['Propietaria'],           'ruta' => 'reportes.platos', 'patron' => 'reportes.platos', 'dibujo' => 'grafico'],
        ['titulo' => 'Horas de mayor demanda', 'detalle' => 'Pedidos por hora para prepararse antes del movimiento.',         'roles' => ['Propietaria'],           'ruta' => 'reportes.horas',  'patron' => 'reportes.horas',  'dibujo' => 'reloj'],
        ['titulo' => 'Zonas de delivery', 'detalle' => 'Barrios y tarifa de la moto: agregar, editar y eliminar zonas.',     'roles' => ['Propietaria'],           'ruta' => 'zonas.index',    'patron' => 'zonas.*',    'dibujo' => 'moto'],
        ['titulo' => 'Compras de bebidas', 'detalle' => 'Anotar lo comprado al proveedor: producto, cantidad y monto.',      'roles' => ['Propietaria'],           'ruta' => 'compras.index',   'patron' => 'compras.*',       'dibujo' => 'botella'],
        ['titulo' => 'Usuarios y roles',  'detalle' => 'Roles de propietaria, cajera y cocina; aprobación de cuentas nuevas.', 'roles' => ['Propietaria'],         'ruta' => 'usuarios.index', 'patron' => 'usuarios.*', 'dibujo' => 'llave'],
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

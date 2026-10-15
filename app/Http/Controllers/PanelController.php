<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pantalla principal tras el login: muestra solo los módulos que corresponden a los roles del usuario.
 * Los módulos se habilitan en los siguientes hitos (disponible => true).
 */
class PanelController extends Controller
{
    private const MODULOS = [
        ['titulo' => 'Pedidos',             'detalle' => 'Registro de pedidos presenciales, por teléfono y WhatsApp.', 'roles' => ['Administrador', 'Cajero'],   'disponible' => false],
        ['titulo' => 'Cocina',              'detalle' => 'Cola de preparación y control de tiempos de espera.',        'roles' => ['Administrador', 'Cocinero'], 'disponible' => false],
        ['titulo' => 'Caja y arqueo',       'detalle' => 'Cobros en efectivo y QR, y cierre diario de caja.',          'roles' => ['Administrador', 'Cajero'],   'disponible' => false],
        ['titulo' => 'Compras y gastos',    'detalle' => 'Compras a proveedores y gastos operativos.',                 'roles' => ['Administrador'],             'disponible' => false],
        ['titulo' => 'Productos y precios', 'detalle' => 'Menú, categorías, precios y disponibilidad.',                'roles' => ['Administrador'],             'disponible' => false],
        ['titulo' => 'Usuarios y roles',    'detalle' => 'Altas, bajas y permisos del personal.',                      'roles' => ['Administrador'],             'disponible' => false],
        ['titulo' => 'Reportes',            'detalle' => 'Ventas, conciliación financiera y diferencias de caja.',     'roles' => ['Administrador'],             'disponible' => false],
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

        return view('panel', compact('usuario', 'roles', 'modulos'));
    }
}

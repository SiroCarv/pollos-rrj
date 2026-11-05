<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pantalla principal tras el login: muestra solo los módulos que corresponden a los roles del usuario.
 * Los módulos con `ruta` están construidos (sprints 1 a 4); los demás se habilitan en el sprint 5.
 */
class PanelController extends Controller
{
    /**
     * Módulos del sistema. `ruta` null = todavía no construido (sprint 5, ver el plan de sprints).
     */
    private const MODULOS = [
        ['titulo' => 'Nuevo pedido',          'detalle' => 'Platos, extras, canal, delivery y cobro en pocos toques.',           'roles' => ['Cajera', 'Propietaria'],   'ruta' => 'pedidos.nuevo'],
        ['titulo' => 'Pedidos del día',       'detalle' => 'Estado de cada pedido de la jornada y entrega al cliente.',          'roles' => ['Cajera', 'Propietaria'],   'ruta' => 'pedidos.lista'],
        ['titulo' => 'Cola de cocina',        'detalle' => 'Pedidos por hora de llegada y cambio de estado.',                    'roles' => ['Cocina', 'Propietaria'],   'ruta' => 'cocina.cola'],
        ['titulo' => 'Caja y arqueo',         'detalle' => 'Caja inicial, conteo de billetes y cierre de la jornada.',           'roles' => ['Propietaria'],             'ruta' => 'caja.index'],
        ['titulo' => 'Compras de bebidas',    'detalle' => 'Compras al proveedor de bebidas con cantidad y monto.',              'roles' => ['Propietaria'],             'ruta' => 'compras.index'],
        ['titulo' => 'Platos más vendidos',   'detalle' => 'Pollo, salchipapas y hamburguesas por fecha de trabajo.',            'roles' => ['Propietaria'],             'ruta' => 'reportes.platos'],
        ['titulo' => 'Horas de mayor demanda', 'detalle' => 'Cantidad de pedidos por hora en un rango de días.',                 'roles' => ['Propietaria'],             'ruta' => 'reportes.horas'],
        ['titulo' => 'Usuarios y roles',      'detalle' => 'Asignación de los roles de propietaria, cajera y cocina.',           'roles' => ['Propietaria'],             'ruta' => 'usuarios.index'],
        ['titulo' => 'Arroz agotado',         'detalle' => 'Aviso de arroz agotado y espera de 30 minutos (sprint 5).',          'roles' => ['Cocina', 'Propietaria'],   'ruta' => null],
        ['titulo' => 'Resumen del día e historial', 'detalle' => 'Dashboard con ventas, efectivo, QR y búsqueda de pedidos (sprint 5).', 'roles' => ['Propietaria'],       'ruta' => null],
        ['titulo' => 'Menú y tarifas',        'detalle' => 'Edición de ítems, precios y tarifas de delivery (sprint 5).',        'roles' => ['Propietaria'],             'ruta' => null],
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
            ->map(fn (array $m) => $m + ['disponible' => $m['ruta'] !== null])
            ->values();

        return view('panel', compact('usuario', 'roles', 'modulos'));
    }
}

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
     * Módulos del sistema. `ruta` null = todavía no construido (sprint 5, ver el plan de sprints).
     */
    private const MODULOS = [
        ['titulo' => 'Compras de bebidas',    'detalle' => 'Compras al proveedor de bebidas con cantidad y monto.',              'roles' => ['Propietaria'], 'ruta' => 'compras.index'],
        ['titulo' => 'Platos más vendidos',   'detalle' => 'Pollo, salchipapas y hamburguesas por fecha de trabajo.',            'roles' => ['Propietaria'], 'ruta' => 'reportes.platos'],
        ['titulo' => 'Horas de mayor demanda', 'detalle' => 'Cantidad de pedidos por hora en un rango de días.',                 'roles' => ['Propietaria'], 'ruta' => 'reportes.horas'],
        ['titulo' => 'Usuarios y roles',      'detalle' => 'Asignación de los roles de propietaria, cajera y cocina.',           'roles' => ['Propietaria'], 'ruta' => 'usuarios.index'],
        ['titulo' => 'Resumen del día e historial', 'detalle' => 'Dashboard con ventas, efectivo, QR y búsqueda de pedidos (sprint 5).', 'roles' => ['Propietaria'], 'ruta' => null],
        ['titulo' => 'Menú y tarifas',        'detalle' => 'Edición de ítems, precios y tarifas de delivery (sprint 5).',        'roles' => ['Propietaria'], 'ruta' => null],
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

        $soloApp = $modulos->isEmpty();

        return view('panel', compact('usuario', 'roles', 'modulos', 'soloApp'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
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
     * Secciones del panel web (las usan la pantalla principal y el menú lateral), en el orden de los mockups.
     * "modulo" es el módulo que debe tener alguno de los roles (SCRUM-49); null = solo la propietaria.
     */
    public const MODULOS = [
        ['titulo' => 'Resumen del día',   'detalle' => 'Ventas, efectivo, QR, delivery y compras de la jornada.',                 'modulo' => 'reportes', 'ruta' => 'resumen.index',    'patron' => 'resumen.*',        'dibujo' => 'grafico'],
        ['titulo' => 'Historial de pedidos', 'detalle' => 'Buscar los pedidos, ver lo cobrado y el detalle de cada uno.',         'modulo' => null,       'ruta' => 'historial.index',  'patron' => 'historial.*',      'dibujo' => 'pedido'],
        ['titulo' => 'Caja',              'detalle' => 'Abrir la caja contando billetes y monedas.',                              'modulo' => 'caja',     'ruta' => 'caja.index',       'patron' => 'caja.*',           'dibujo' => 'caja'],
        ['titulo' => 'Historial de cajas', 'detalle' => 'Aperturas, cierres, ingresos y el arqueo de cada caja.',                 'modulo' => null,       'ruta' => 'cajas.index',      'patron' => 'cajas.*',          'dibujo' => 'monedas'],
        ['titulo' => 'Platos más vendidos', 'detalle' => 'Cuánto pollo, salchipapa y hamburguesa se vendió en cada fecha.',      'modulo' => 'reportes', 'ruta' => 'reportes.platos',  'patron' => 'reportes.platos',  'dibujo' => 'pollo'],
        ['titulo' => 'Horas de mayor demanda', 'detalle' => 'Pedidos por hora para prepararse antes del movimiento.',             'modulo' => 'reportes', 'ruta' => 'reportes.horas',   'patron' => 'reportes.horas',   'dibujo' => 'reloj'],
        ['titulo' => 'Reporte semanal',   'detalle' => 'Ventas y compras de cada fecha de la semana y su total.',                 'modulo' => 'reportes', 'ruta' => 'reportes.semanal', 'patron' => 'reportes.semanal', 'dibujo' => 'luna'],
        ['titulo' => 'Menú y tarifas',    'detalle' => 'Ítems y precios del menú, barrios y tarifa de la moto.',                  'modulo' => 'menu',     'ruta' => 'menu.index',       'patron' => ['menu.*', 'zonas.*'], 'dibujo' => 'moto'],
        ['titulo' => 'Compras de bebidas', 'detalle' => 'Anotar lo comprado al proveedor: producto, cantidad y monto.',           'modulo' => 'compras',  'ruta' => 'compras.index',    'patron' => 'compras.*',        'dibujo' => 'botella'],
        ['titulo' => 'Usuarios y roles',  'detalle' => 'Crear cuentas y roles, y aprobar los registros.',                         'modulo' => null,       'ruta' => 'usuarios.index',   'patron' => ['usuarios.*', 'roles.*'], 'dibujo' => 'llave'],
    ];

    /** Las secciones con su indicador de acceso para este usuario. */
    public static function secciones(Usuario $usuario): Collection
    {
        $propietaria = $usuario->tieneRol(Rol::PROPIETARIA);
        $modulos = $usuario->modulos();

        return collect(self::MODULOS)->map(fn (array $m) => $m + [
            'permitido' => $m['modulo'] === null ? $propietaria : in_array($m['modulo'], $modulos, true),
        ]);
    }

    /** "/" lleva al panel si hay sesión, o al login si no. */
    public function inicio(): RedirectResponse
    {
        return Auth::check() ? redirect()->route('panel') : redirect()->route('login');
    }

    public function mostrar(): View
    {
        $usuario = Auth::user();
        $roles = $usuario->roles()->orderBy('rol.id')->pluck('nombre');

        $modulos = self::secciones($usuario)->where('permitido', true)->values();

        $soloApp = $modulos->isEmpty();
        $enCocina = $usuario->puede('cocina') && ! $usuario->puede('pedidos');

        return view('panel', compact('usuario', 'roles', 'modulos', 'soloApp', 'enCocina'));
    }
}

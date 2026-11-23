<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Usuarios y roles (W10): asignar roles (SCRUM-37, RF-01.2) y aprobar o rechazar las cuentas
 * que se registraron desde la app o la web (SCRUM-38, RF-01.4). Cada usuario puede tener uno o varios roles.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            // Primero las solicitudes pendientes, para que la propietaria las vea de inmediato.
            'usuarios' => Usuario::with(['roles', 'rolSolicitado'])
                ->orderByRaw("CASE estado WHEN 'pendiente' THEN 0 ELSE 1 END")->orderBy('id')->get(),
            'roles'    => Rol::orderBy('id')->get(),
        ]);
    }

    public function guardarRoles(Request $request, Usuario $usuario): RedirectResponse
    {
        if ($usuario->estado !== Usuario::ACTIVO) {
            return back()->withErrors(['roles' => 'Primero apruebe la cuenta de ' . $usuario->usuario . ' para asignarle roles.']);
        }

        $datos = $request->validate([
            'roles'   => ['required', 'array', 'min:1'],
            'roles.*' => ['exists:rol,id'],
        ], ['roles.required' => 'Cada usuario debe tener al menos un rol.', 'roles.min' => 'Cada usuario debe tener al menos un rol.']);

        // La propietaria no puede quitarse a sí misma el rol de propietaria (se quedaría sin acceso a la administración).
        $propietaria = Rol::where('nombre', 'Propietaria')->value('id');
        if ($usuario->is($request->user()) && ! in_array((string) $propietaria, array_map('strval', $datos['roles']), true)) {
            return back()->withErrors(['roles' => 'No puede quitarse a sí misma el rol de propietaria.']);
        }

        $usuario->roles()->sync($datos['roles']);

        return back()->with('ok', 'Roles de ' . $usuario->usuario . ' guardados.');
    }

    /** Aprueba la cuenta: queda activa y con el rol que pidió (después se puede ajustar en "Asignar roles"). */
    public function aprobar(Usuario $usuario): RedirectResponse
    {
        if ($usuario->estado === Usuario::ACTIVO) {
            return back()->withErrors(['usuario' => 'La cuenta de ' . $usuario->usuario . ' ya está aprobada.']);
        }
        if (! $usuario->rol_solicitado_id) {
            return back()->withErrors(['usuario' => 'La cuenta de ' . $usuario->usuario . ' no pidió ningún rol.']);
        }

        $usuario->update(['estado' => Usuario::ACTIVO, 'activo' => true]);
        $usuario->roles()->sync([$usuario->rol_solicitado_id]);

        return back()->with('ok', 'Cuenta de ' . $usuario->usuario . ' aprobada con el rol ' . $usuario->rolSolicitado->nombre . '.');
    }

    /** Rechaza una solicitud pendiente: la cuenta no puede ingresar. */
    public function rechazar(Usuario $usuario): RedirectResponse
    {
        if (! $usuario->estaPendiente()) {
            return back()->withErrors(['usuario' => 'Solo se pueden rechazar las solicitudes pendientes.']);
        }

        $usuario->update(['estado' => Usuario::RECHAZADO, 'activo' => false]);

        return back()->with('ok', 'Solicitud de ' . $usuario->usuario . ' rechazada.');
    }
}

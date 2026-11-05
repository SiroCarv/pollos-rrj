<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Usuarios y roles (W10, CU-02, RF-01.2): cada usuario puede tener uno o varios roles. */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => Usuario::with('roles')->orderBy('id')->get(),
            'roles'    => Rol::orderBy('id')->get(),
        ]);
    }

    public function guardarRoles(Request $request, Usuario $usuario): RedirectResponse
    {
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
}

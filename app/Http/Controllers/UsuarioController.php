<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Recuperacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Usuarios y roles (W10): asignar roles (SCRUM-37, RF-01.2) y aprobar o rechazar las cuentas
 * que se registraron desde la app o la web (SCRUM-38, RF-01.4). Cada usuario puede tener uno o varios roles.
 * También se atienden aquí las solicitudes de "olvidé mi contraseña" (SCRUM-39) y se corrigen los correos
 * mal escritos de las demás cuentas (SCRUM-53).
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            // Primero las solicitudes pendientes, para que la propietaria las vea de inmediato.
            'usuarios' => Usuario::with(['roles', 'rolSolicitado', 'solicitudesPendientes'])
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

    /** Atiende "olvidé mi contraseña": genera una contraseña temporal y la muestra una sola vez. */
    public function restablecer(Usuario $usuario, Recuperacion $recuperacion): RedirectResponse
    {
        if ($usuario->solicitudesPendientes()->doesntExist()) {
            return back()->withErrors(['usuario' => $usuario->usuario . ' no tiene una solicitud de recuperación pendiente.']);
        }

        return back()->with('clave_temporal', ['usuario' => $usuario->usuario, 'clave' => $recuperacion->darClaveTemporal($usuario)]);
    }

    /** Corrige o agrega el correo de otra cuenta, para que le llegue el enlace de recuperación (SCRUM-53). */
    public function corregirCorreo(Request $request, Usuario $usuario): RedirectResponse
    {
        // El de la propietaria solo cambia desde "Mi correo", que pide su contraseña.
        if ($usuario->tieneRol('Propietaria')) {
            return back()->withErrors(['correo' => 'El correo de la propietaria se cambia en «Mi correo», con su contraseña.']);
        }

        $datos = $request->validate([
            'correo' => ['required', 'email', 'max:100', Rule::unique('usuario', 'email')->ignore($usuario->id)],
        ], [
            'correo.required' => 'Escribe el correo de ' . $usuario->usuario . '.',
            'correo.email'    => 'El correo de ' . $usuario->usuario . ' no está bien escrito.',
            'correo.max'      => 'El correo es demasiado largo.',
            'correo.unique'   => 'Ese correo ya lo usa otra cuenta.',
        ]);

        // El enlace enviado al correo anterior deja de servir.
        if ($usuario->email && $usuario->email !== $datos['correo']) {
            DB::table('password_reset_tokens')->where('email', $usuario->email)->delete();
        }
        $usuario->update(['email' => $datos['correo']]);

        return back()->with('ok', 'Correo de ' . $usuario->usuario . ' guardado: ' . $datos['correo'] . '.');
    }

    /** Correo al que llega el enlace si la propietaria olvida su contraseña. Se pide la contraseña actual. */
    public function guardarCorreo(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $datos = $request->validate([
            'email'           => ['required', 'email', 'max:100', Rule::unique('usuario', 'email')->ignore($usuario->id)],
            'password_actual' => ['required', 'current_password'],
        ], [
            'email.required'                   => 'Escribe tu correo.',
            'email.email'                      => 'El correo no está bien escrito.',
            'email.unique'                     => 'Ese correo ya lo usa otra cuenta.',
            'password_actual.required'         => 'Escribe tu contraseña actual para cambiar el correo.',
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
        ]);

        if ($usuario->email && $usuario->email !== $datos['email']) {
            DB::table('password_reset_tokens')->where('email', $usuario->email)->delete();
        }
        $usuario->update(['email' => $datos['email']]);

        return back()->with('ok', 'Correo guardado. Si olvidas tu contraseña, el enlace llegará a ' . $datos['email'] . '.');
    }
}

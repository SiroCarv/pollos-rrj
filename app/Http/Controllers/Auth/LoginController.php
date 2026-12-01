<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Inicio y cierre de sesión.
 *
 * Seguridad: bcrypt (Hash), protección CSRF de Laravel (@csrf), sesión regenerada al entrar,
 * mensaje genérico ante error (no revela si el usuario existe) y bloqueo por intentos fallidos.
 */
class LoginController extends Controller
{
    /** Hash de relleno: se verifica cuando el usuario no existe para que la respuesta tarde igual. */
    private const HASH_RELLENO = '$2y$10$MLrafn9Ywip7i3pcXUeT9uTgzw1XGl6SBdewvdMq6vmZpuZrmjwZ.';

    private const MSG_GENERICO = 'Usuario o contraseña incorrectos.';

    private const MAX_INTENTOS_USUARIO = 5;    // por usuario + IP
    private const MAX_INTENTOS_IP = 20;        // por IP (cualquier usuario)
    private const BLOQUEO_SEG = 900;           // 15 minutos

    public function mostrar(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('panel');
        }

        return view('auth.login');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'usuario'  => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'usuario.required'  => 'Ingresa tu usuario y tu contraseña.',
            'password.required' => 'Ingresa tu usuario y tu contraseña.',
            'usuario.max'       => self::MSG_GENERICO,
            'password.max'      => self::MSG_GENERICO,
        ]);

        $login = trim($datos['usuario']);
        $claveUsuario = 'login|' . Str::lower($login) . '|' . $request->ip();
        $claveIp = 'login-ip|' . $request->ip();

        // --- Protección contra fuerza bruta ---
        if (RateLimiter::tooManyAttempts($claveUsuario, self::MAX_INTENTOS_USUARIO)
            || RateLimiter::tooManyAttempts($claveIp, self::MAX_INTENTOS_IP)) {
            $espera = max(RateLimiter::availableIn($claveUsuario), RateLimiter::availableIn($claveIp));
            $min = (int) ceil($espera / 60);
            $this->fallo('Demasiados intentos fallidos. Vuelve a intentar en ' . $min . ' minuto' . ($min === 1 ? '' : 's') . '.');
        }

        // --- Verificación de credenciales ---
        $usuario = Usuario::where('usuario', $login)->first();
        $correcta = Hash::check($datos['password'], $usuario?->password ?? self::HASH_RELLENO);

        if (! $usuario || ! $correcta || $usuario->eliminado_en) {
            RateLimiter::hit($claveUsuario, self::BLOQUEO_SEG);
            RateLimiter::hit($claveIp, self::BLOQUEO_SEG);
            $this->fallo(self::MSG_GENERICO);
        }

        // La contraseña es correcta: ahora se revisa el estado de la cuenta.
        if ($usuario->estado === Usuario::PENDIENTE) {
            $this->fallo('Tu cuenta está pendiente de aprobación. La propietaria debe aprobarla antes de que puedas ingresar.');
        }
        if ($usuario->estado === Usuario::RECHAZADO) {
            $this->fallo('Tu solicitud de acceso fue rechazada. Comunícate con la propietaria.');
        }
        if (! $usuario->activo) {
            $this->fallo('Tu cuenta está desactivada. Comunícate con el administrador.');
        }
        if ($usuario->roles()->doesntExist()) {
            $this->fallo('Tu usuario no tiene un rol asignado. Comunícate con el administrador.');
        }

        if (Hash::needsRehash($usuario->password)) {
            $usuario->forceFill(['password' => Hash::make($datos['password'])])->save();
        }

        RateLimiter::clear($claveUsuario);
        Auth::login($usuario);
        $request->session()->regenerate();      // nuevo id de sesión (anti fijación de sesión)

        return redirect()->route('panel');
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('ok', 'Cerraste sesión correctamente.');
    }

    /** Vuelve al formulario con el mensaje de error (y conserva el usuario escrito). */
    private function fallo(string $mensaje): never
    {
        throw ValidationException::withMessages(['usuario' => $mensaje]);
    }
}

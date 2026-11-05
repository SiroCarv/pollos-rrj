<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TokenAcceso;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Login de la app Kotlin (RF-01, RNF-04). Misma política que el login web: bcrypt, mensaje genérico
 * y bloqueo temporal por intentos fallidos. Devuelve un token que la app guarda y envía como Bearer.
 */
class AuthController extends Controller
{
    private const HASH_RELLENO = '$2y$10$MLrafn9Ywip7i3pcXUeT9uTgzw1XGl6SBdewvdMq6vmZpuZrmjwZ.';
    private const MSG_GENERICO = 'Usuario o contraseña incorrectos.';
    private const MAX_INTENTOS = 5;
    private const BLOQUEO_SEG = 900;

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'usuario'     => ['required', 'string', 'max:50'],
            'password'    => ['required', 'string', 'max:255'],
            'dispositivo' => ['nullable', 'string', 'max:80'],
        ], ['usuario.required' => 'Ingrese su usuario y su contraseña.', 'password.required' => 'Ingrese su usuario y su contraseña.']);

        $login = trim($datos['usuario']);
        $clave = 'api-login|' . Str::lower($login) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            $min = (int) ceil(RateLimiter::availableIn($clave) / 60);

            return response()->json(['message' => 'Demasiados intentos fallidos. Vuelva a intentar en ' . $min . ' minuto' . ($min === 1 ? '' : 's') . '.'], 429);
        }

        $usuario = Usuario::where('usuario', $login)->first();
        $correcta = Hash::check($datos['password'], $usuario?->password ?? self::HASH_RELLENO);

        if (! $usuario || ! $correcta) {
            RateLimiter::hit($clave, self::BLOQUEO_SEG);

            return response()->json(['message' => self::MSG_GENERICO], 401);
        }
        if (! $usuario->activo) {
            return response()->json(['message' => 'Su cuenta está desactivada. Comuníquese con el administrador.'], 403);
        }
        if ($usuario->roles()->doesntExist()) {
            return response()->json(['message' => 'Su usuario no tiene un rol asignado. Comuníquese con el administrador.'], 403);
        }

        RateLimiter::clear($clave);
        [, $token] = TokenAcceso::emitir($usuario, $datos['dispositivo'] ?? null);

        return response()->json(['token' => $token, 'usuario' => $this->usuario($usuario)]);
    }

    public function yo(Request $request): JsonResponse
    {
        return response()->json($this->usuario($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('token_acceso')->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    private function usuario(Usuario $u): array
    {
        return [
            'id'              => $u->id,
            'nombre_completo' => $u->nombre_completo,
            'usuario'         => $u->usuario,
            'roles'           => $u->roles()->orderBy('rol.id')->pluck('nombre')->values(),
        ];
    }
}

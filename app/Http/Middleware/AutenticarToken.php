<?php

namespace App\Http\Middleware;

use App\Models\TokenAcceso;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autenticación de la API con "Authorization: Bearer <token>" (app Kotlin). Sin sesión ni cookies.
 * Uso en rutas: ->middleware('token')
 */
class AutenticarToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ? TokenAcceso::buscar($request->bearerToken()) : null;
        $usuario = $token?->usuario;

        if (! $token || ! $usuario || ! $usuario->activo) {
            return response()->json(['message' => 'Sesión no válida. Inicie sesión de nuevo.'], 401);
        }

        if (! $token->ultimo_uso || $token->ultimo_uso->diffInMinutes(now()) >= 5) {
            $token->update(['ultimo_uso' => now()]);
        }

        Auth::setUser($usuario);
        $request->setUserResolver(fn () => $usuario);
        $request->attributes->set('token_acceso', $token);

        return $next($request);
    }
}

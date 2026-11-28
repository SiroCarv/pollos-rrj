<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Recuperacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Cambio obligatorio de la contraseña temporal en el primer ingreso (SCRUM-39). */
class ClaveController extends Controller
{
    public function formulario(Request $request): View|RedirectResponse
    {
        if (! $request->user()->debe_cambiar_password) {
            return redirect()->route('panel');
        }

        return view('auth.cambiar-clave');
    }

    public function guardar(Request $request, Recuperacion $recuperacion): RedirectResponse
    {
        if (! $request->user()->debe_cambiar_password) {
            return redirect()->route('panel');
        }

        $datos = $request->validate(
            ['password_actual' => ['required', 'string', 'max:255'], 'password' => Recuperacion::reglasClave()],
            Recuperacion::mensajesClave(),
        );
        $recuperacion->cambiarTemporal($request->user(), $datos['password_actual'], $datos['password'], $request->session()->getId());
        $request->session()->regenerate();

        return redirect()->route('panel')->with('ok', 'Contraseña cambiada.');
    }
}

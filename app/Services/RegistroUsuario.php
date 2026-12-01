<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Registro de usuario con aprobación (SCRUM-38, RF-01.4, CU-16). Lo usan la pantalla M26 de la app (API)
 * y W12 de la web. Se pide el correo, que solo sirve para recuperar la contraseña (se ingresa con usuario
 * y contraseña). La cuenta se crea PENDIENTE y sin roles; no puede ingresar hasta que la propietaria
 * la apruebe en "Usuarios y roles" (W10). Se ofrecen los roles de cajera, cocina y los que ella haya creado.
 */
class RegistroUsuario
{
    /** Roles que puede pedir quien se registra: todos menos propietaria, que no se auto-registra (SCRUM-49). */
    public static function rolesOfrecidos(): array
    {
        return Rol::where('nombre', '!=', Rol::PROPIETARIA)->orderBy('id')->pluck('nombre')->all();
    }

    public static function reglas(): array
    {
        return [
            'nombre_completo' => ['required', 'string', 'min:3', 'max:100'],
            'usuario'         => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:usuario,usuario'],
            'email'           => ['required', 'email', 'max:100', 'unique:usuario,email'],
            'password'        => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'rol'             => ['required', Rule::in(self::rolesOfrecidos())],
        ];
    }

    public static function mensajes(): array
    {
        return [
            'nombre_completo.required' => 'Escriba su nombre completo.',
            'nombre_completo.min'      => 'Escriba su nombre completo.',
            'usuario.required'         => 'Escriba el usuario con el que va a ingresar.',
            'usuario.min'              => 'El usuario debe tener al menos 3 caracteres.',
            'usuario.regex'            => 'El usuario solo puede tener letras, números, punto, guion y guion bajo.',
            'usuario.unique'           => 'Ese usuario ya existe. Elija otro.',
            'email.required'           => 'Escriba su correo.',
            'email.email'              => 'El correo no está bien escrito.',
            'email.max'                => 'El correo es demasiado largo.',
            'email.unique'             => 'Ese correo ya lo usa otra cuenta.',
            'password.required'        => 'Escriba una contraseña.',
            'password.min'             => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'       => 'Las contraseñas no coinciden.',
            'rol.required'             => 'Elija el rol que solicita.',
            'rol.in'                   => 'Elija uno de los roles de la lista.',
        ];
    }

    /** Crea la cuenta pendiente. $datos ya viene validado con reglas(). */
    public function registrar(array $datos): Usuario
    {
        return Usuario::create([
            'nombre_completo'   => trim($datos['nombre_completo']),
            'usuario'           => trim($datos['usuario']),
            'email'             => trim($datos['email']),
            'password'          => Hash::make($datos['password']),
            'activo'            => false,
            'estado'            => Usuario::PENDIENTE,
            'rol_solicitado_id' => Rol::where('nombre', $datos['rol'])->value('id'),
        ]);
    }
}

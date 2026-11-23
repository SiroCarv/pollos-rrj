<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

/**
 * Registro de usuario con aprobación (SCRUM-38, RF-01.4, CU-16). Lo usan la pantalla M26 de la app (API)
 * y W12 de la web: la cuenta se crea PENDIENTE y sin roles; no puede ingresar hasta que la propietaria
 * la apruebe en "Usuarios y roles" (W10). Solo se ofrecen los roles de cajera y cocina.
 */
class RegistroUsuario
{
    /** Roles que puede pedir quien se registra. La propietaria no se auto-registra. */
    public const ROLES_OFRECIDOS = ['Cajera', 'Cocina'];

    public static function reglas(): array
    {
        return [
            'nombre_completo' => ['required', 'string', 'min:3', 'max:100'],
            'usuario'         => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:usuario,usuario'],
            'password'        => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'rol'             => ['required', 'in:' . implode(',', self::ROLES_OFRECIDOS)],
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
            'password.required'        => 'Escriba una contraseña.',
            'password.min'             => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed'       => 'Las contraseñas no coinciden.',
            'rol.required'             => 'Elija el rol que solicita.',
            'rol.in'                   => 'Elija cajera o cocina.',
        ];
    }

    /** Crea la cuenta pendiente. $datos ya viene validado con reglas(). */
    public function registrar(array $datos): Usuario
    {
        return Usuario::create([
            'nombre_completo'   => trim($datos['nombre_completo']),
            'usuario'           => trim($datos['usuario']),
            'password'          => Hash::make($datos['password']),
            'activo'            => false,
            'estado'            => Usuario::PENDIENTE,
            'rol_solicitado_id' => Rol::where('nombre', $datos['rol'])->value('id'),
        ]);
    }
}

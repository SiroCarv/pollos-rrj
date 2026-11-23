<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Roles y usuarios de demostración. Contraseña de los tres: Rrj2026*
 * Cámbialas o elimina estos usuarios antes de usar el sistema con datos reales.
 */
class LoginSeeder extends Seeder
{
    public const CLAVE_DEMO = 'Rrj2026*';

    public function run(): void
    {
        $roles = [];
        foreach (['Propietaria', 'Cajera', 'Cocina'] as $nombre) {
            $roles[$nombre] = Rol::firstOrCreate(['nombre' => $nombre]);
        }

        $usuarios = [
            ['admin',   'José Sebastián Carvajal Aguilera', ['Propietaria', 'Cajera', 'Cocina']],   // la propietaria tiene los 3 roles (RF-01.2)
            ['caja1',   'Cajera de Prueba',                 ['Cajera']],
            ['cocina1', 'Cocina de Prueba',                 ['Cocina']],
        ];

        foreach ($usuarios as [$login, $nombre, $rolesUsuario]) {
            $usuario = Usuario::updateOrCreate(
                ['usuario' => $login],
                [
                    'nombre_completo' => $nombre,
                    'password'        => Hash::make(self::CLAVE_DEMO),
                    'activo'          => true,
                    'estado'          => Usuario::ACTIVO,
                ]
            );
            $usuario->roles()->sync(collect($rolesUsuario)->map(fn ($r) => $roles[$r]->id)->all());
        }
    }
}

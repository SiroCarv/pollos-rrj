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
        foreach (['Administrador', 'Cajero', 'Cocinero'] as $nombre) {
            $roles[$nombre] = Rol::firstOrCreate(['nombre' => $nombre]);
        }

        $usuarios = [
            ['admin',   'José Sebastián Carvajal Aguilera', 'Administrador'],
            ['caja1',   'Cajero de Prueba',                 'Cajero'],
            ['cocina1', 'Cocinero de Prueba',               'Cocinero'],
        ];

        foreach ($usuarios as [$login, $nombre, $rol]) {
            $usuario = Usuario::updateOrCreate(
                ['usuario' => $login],
                [
                    'nombre_completo' => $nombre,
                    'password'        => Hash::make(self::CLAVE_DEMO),
                    'activo'          => true,
                ]
            );
            $usuario->roles()->syncWithoutDetaching([$roles[$rol]->id]);
        }
    }
}

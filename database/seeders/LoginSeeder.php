<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Roles y usuarios de demostración. Contraseña de los tres: Rrj2026*
 * Cámbialas o elimina estos usuarios antes de usar el sistema con datos reales.
 * La cuenta de la propietaria se crea con el correo de PROPIETARIA_CORREO (.env), para recuperar su contraseña.
 */
class LoginSeeder extends Seeder
{
    public const CLAVE_DEMO = 'Rrj2026*';

    public function run(): void
    {
        $roles = [];
        foreach (Rol::BASE as $nombre => $modulos) {
            $roles[$nombre] = Rol::updateOrCreate(['nombre' => $nombre], ['es_base' => true]);
            $roles[$nombre]->guardarModulos($modulos);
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
                    'eliminado_en'    => null,
                ]
            );
            $usuario->roles()->sync(collect($rolesUsuario)->map(fn ($r) => $roles[$r]->id)->all());

            // No pisa un correo que la propietaria ya haya guardado desde el panel.
            if ($login === 'admin' && ! $usuario->email && config('pollos.correo_propietaria')) {
                $usuario->update(['email' => config('pollos.correo_propietaria')]);
            }
        }
    }
}

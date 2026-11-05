<?php

namespace Database\Seeders;

use App\Models\CategoriaProducto;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\ZonaDelivery;
use Illuminate\Database\Seeder;

/**
 * Menú, tarifas de delivery y proveedor de bebidas con los valores del perfil (puntos 3.1.1 y RF-02, RF-04, RF-06).
 */
class NegocioSeeder extends Seeder
{
    public function run(): void
    {
        $cat = [];
        foreach (['Pollo', 'Hamburguesa', 'Salchipapa', 'Extra'] as $nombre) {
            $cat[$nombre] = CategoriaProducto::firstOrCreate(['nombre' => $nombre]);
        }

        $menu = [
            ['Pollo', 'Pollo económico pierna', 18],
            ['Pollo', 'Pollo económico ala', 18],
            ['Pollo', 'Pollo económico contra', 18],
            ['Pollo', 'Pollo económico pecho', 20],
            ['Hamburguesa', 'Hamburguesa', 17],
            ['Salchipapa', 'Salchipapa', 16],
            ['Extra', 'Pura papa (recargo)', 1],
            ['Extra', 'Porción de papa', 7],
            ['Extra', 'Porción de arroz', 4],
            ['Extra', 'Salsa extra', 3],
        ];
        foreach ($menu as [$categoria, $nombre, $precio]) {
            Producto::updateOrCreate(
                ['nombre' => $nombre],
                ['categoria_id' => $cat[$categoria]->id, 'precio' => $precio, 'disponible' => true]
            );
        }

        $zonas = [['Villa Sol 1', 6], ['Villa Sol 2', 6], ['Villa Arturo', 7], ['Tundi', 7], ['Viana', 8], ['Jorori', 10]];
        foreach ($zonas as [$nombre, $tarifa]) {
            ZonaDelivery::updateOrCreate(['nombre' => $nombre], ['tarifa_base' => $tarifa, 'recargo_lluvia' => 1, 'activo' => true]);
        }

        Proveedor::firstOrCreate(['nombre' => 'Distribuidora de bebidas']);
    }
}

<?php

namespace Database\Seeders;

use App\Models\CategoriaProducto;
use App\Models\Producto;
use App\Models\ZonaDelivery;
use Illuminate\Database\Seeder;

/**
 * Menú y tarifas de delivery con los valores del perfil (puntos 3.1.1 y RF-02, RF-04).
 */
class NegocioSeeder extends Seeder
{
    public function run(): void
    {
        $cat = [];
        foreach (['Pollo', 'Hamburguesa', 'Salchipapa', 'Extra'] as $nombre) {
            $cat[$nombre] = CategoriaProducto::firstOrCreate(['nombre' => $nombre]);
        }

        // [categoría, nombre, precio, imagen (nombre del dibujo en la app)]
        $menu = [
            ['Pollo', 'Pollo económico pierna', 18, 'pierna'],
            ['Pollo', 'Pollo económico ala', 18, 'ala'],
            ['Pollo', 'Pollo económico contra', 18, 'contra'],
            ['Pollo', 'Pollo económico pecho', 20, 'pecho'],
            ['Hamburguesa', 'Hamburguesa', 17, 'hamburguesa'],
            ['Salchipapa', 'Salchipapa', 16, 'salchipapa'],
            ['Extra', 'Pura papa (recargo)', 1, null],
            ['Extra', 'Puro arroz (recargo)', 1, null],
            ['Extra', 'Porción de papa', 7, 'papas'],
            ['Extra', 'Porción de arroz', 4, 'arroz'],
            ['Extra', 'Salsa extra', 3, 'salsa'],
        ];
        foreach ($menu as [$categoria, $nombre, $precio, $imagen]) {
            // Volver a sembrar no repone lo que se eliminó desde "Menú y tarifas".
            if (Producto::onlyTrashed()->where('nombre', $nombre)->exists() && Producto::where('nombre', $nombre)->doesntExist()) {
                continue;
            }
            Producto::updateOrCreate(
                ['nombre' => $nombre],
                ['categoria_id' => $cat[$categoria]->id, 'precio' => $precio, 'disponible' => true, 'imagen' => $imagen]
            );
        }

        $zonas = [['Villa Sol 1', 6], ['Villa Sol 2', 6], ['Villa Arturo', 7], ['Tundi', 7], ['Viana', 8], ['Jorori', 10]];
        foreach ($zonas as [$nombre, $tarifa]) {
            ZonaDelivery::updateOrCreate(['nombre' => $nombre], ['tarifa_base' => $tarifa, 'recargo_lluvia' => 1, 'activo' => true]);
        }

    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 *  - SCRUM-48: billetes y monedas que entrega el cliente al pagar en efectivo (billete_recibido).
 *  - SCRUM-51: imagen de cada producto (producto.imagen guarda el nombre del dibujo).
 *  - Plato con puro arroz (+Bs 1), junto a la pura papa.
 *
 * No borra nada: los pedidos que ya existían quedan sin billetes marcados y sin puro arroz.
 */
return new class extends Migration
{
    private const IMAGENES = [
        'Pollo económico pierna' => 'pierna',
        'Pollo económico ala'    => 'ala',
        'Pollo económico contra' => 'contra',
        'Pollo económico pecho'  => 'pecho',
        'Hamburguesa'            => 'hamburguesa',
        'Salchipapa'             => 'salchipapa',
        'Porción de papa'        => 'papas',
        'Porción de arroz'       => 'arroz',
        'Salsa extra'            => 'salsa',
    ];

    public function up(): void
    {
        Schema::create('billete_recibido', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedido')->cascadeOnDelete();
            $table->decimal('denominacion', 6, 2);
            $table->unsignedInteger('cantidad');
        });

        Schema::table('detalle_pedido', function (Blueprint $table) {
            $table->boolean('puro_arroz')->default(false);
        });

        Schema::table('producto', function (Blueprint $table) {
            $table->string('imagen', 255)->nullable();
        });

        foreach (self::IMAGENES as $producto => $imagen) {
            DB::table('producto')->where('nombre', $producto)->update(['imagen' => $imagen]);
        }

        // El recargo se guarda como un producto más, igual que el de la pura papa. En una base nueva lo crea el seeder.
        $extra = DB::table('categoria_producto')->where('nombre', 'Extra')->value('id');
        if ($extra && ! DB::table('producto')->where('nombre', 'Puro arroz (recargo)')->exists()) {
            DB::table('producto')->insert(['categoria_id' => $extra, 'nombre' => 'Puro arroz (recargo)', 'precio' => 1, 'disponible' => true]);
        }
    }

    public function down(): void
    {
        // El producto del recargo se queda si algún pedido lo usa (no debería: es solo el precio).
        $id = DB::table('producto')->where('nombre', 'Puro arroz (recargo)')->value('id');
        if ($id && ! DB::table('detalle_pedido')->where('producto_id', $id)->exists()) {
            DB::table('producto')->where('id', $id)->delete();
        }

        Schema::table('producto', fn (Blueprint $table) => $table->dropColumn('imagen'));
        Schema::table('detalle_pedido', fn (Blueprint $table) => $table->dropColumn('puro_arroz'));
        Schema::dropIfExists('billete_recibido');
    }
};

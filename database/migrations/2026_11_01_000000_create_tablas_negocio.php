<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del negocio según el diagrama de clases del proyecto: categoria_producto, producto, zona_delivery,
 * pedido, detalle_pedido, arqueo_caja, proveedor y compra_proveedor. Las tablas que no pertenecen a los Sprints 1 a 3
 * (proveedor y compra_proveedor) se eliminan en la migración 2026_11_22_000000_ajustar_alcance_sprints_1_a_3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categoria_producto', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
        });

        Schema::create('producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categoria_producto');
            $table->string('nombre', 80);
            $table->string('descripcion', 255)->nullable();
            $table->decimal('precio', 8, 2);
            $table->boolean('disponible')->default(true);
        });

        Schema::create('zona_delivery', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->decimal('tarifa_base', 6, 2);
            $table->decimal('recargo_lluvia', 6, 2)->default(1);
            $table->boolean('activo')->default(true);
        });

        Schema::create('pedido', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuario');
            $table->string('cliente_nombre', 100)->nullable();
            $table->string('cliente_telefono', 20)->nullable();
            $table->enum('tipo_pedido', ['presencial', 'telefono', 'whatsapp']);
            $table->enum('tipo_entrega', ['llevar', 'mesa', 'delivery']);
            $table->foreignId('zona_delivery_id')->nullable()->constrained('zona_delivery');
            $table->boolean('hay_lluvia')->default(false);
            $table->decimal('costo_delivery', 8, 2)->default(0);
            $table->boolean('pagado')->default(false);
            $table->enum('metodo_pago', ['efectivo', 'qr'])->nullable();
            $table->dateTime('fecha_hora_pago')->nullable();
            $table->decimal('monto_recibido', 8, 2)->nullable();
            $table->decimal('cambio', 8, 2)->nullable();
            $table->enum('estado', ['pendiente', 'en_preparacion', 'listo', 'entregado', 'anulado'])->default('pendiente');
            $table->unsignedInteger('tiempo_espera_min')->nullable();
            $table->decimal('subtotal', 8, 2);
            $table->decimal('total', 8, 2);
            $table->date('fecha_trabajo');
            $table->dateTime('fecha_hora_pedido');
            $table->dateTime('fecha_hora_cocina_inicio')->nullable();
            $table->dateTime('fecha_hora_listo')->nullable();
            $table->dateTime('fecha_hora_entregado')->nullable();

            $table->index(['fecha_trabajo', 'estado']);
        });

        Schema::create('detalle_pedido', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedido')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('producto');
            $table->unsignedInteger('cantidad');
            $table->boolean('pura_papa')->default(false);
            $table->decimal('precio_unitario', 8, 2);
            $table->decimal('subtotal', 8, 2);
        });

        Schema::create('arqueo_caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuario');
            $table->date('fecha_trabajo')->unique();
            $table->decimal('caja_inicial', 10, 2);
            $table->decimal('total_ventas_sistema', 10, 2)->nullable();
            $table->decimal('total_efectivo_sistema', 10, 2)->nullable();
            $table->decimal('total_qr_sistema', 10, 2)->nullable();
            $table->decimal('total_delivery_qr', 10, 2)->nullable();
            $table->decimal('efectivo_contado', 10, 2)->nullable();
            $table->decimal('diferencia', 10, 2)->nullable();
            $table->string('observaciones', 255)->nullable();
            $table->dateTime('cerrado_en')->nullable();   // null = jornada abierta
        });

        Schema::create('proveedor', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('contacto', 100)->nullable();
            $table->string('telefono', 20)->nullable();
        });

        Schema::create('compra_proveedor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedor');
            $table->foreignId('usuario_id')->constrained('usuario');
            $table->date('fecha_trabajo');
            $table->string('producto_descripcion', 150);
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 8, 2);
            $table->decimal('total', 10, 2);
        });
    }

    public function down(): void
    {
        foreach (['compra_proveedor', 'proveedor', 'arqueo_caja', 'detalle_pedido', 'pedido', 'zona_delivery', 'producto', 'categoria_producto'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

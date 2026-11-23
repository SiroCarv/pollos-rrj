<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deja la base de datos solo con lo que piden las historias de los Sprints 1, 2 y 3:
 *
 *  - SCRUM-38 (registrar usuario con aprobación): usuario.estado (pendiente/activo/rechazado) y rol solicitado.
 *  - SCRUM-40 (gestionar zonas de delivery): eliminar una zona es una baja lógica (deleted_at) para no perder el historial
 *    de pedidos; el nombre deja de ser único en la base y se valida entre las zonas no eliminadas.
 *  - Se quitan las tablas de compras de bebidas (proveedor y compra_proveedor), el tiempo de espera por arroz agotado
 *    y el estado "anulado" del pedido: pertenecen a los Sprints 4 y 5.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuario', function (Blueprint $table) {
            $table->string('estado', 15)->default('activo')->after('activo');   // pendiente | activo | rechazado
            $table->foreignId('rol_solicitado_id')->nullable()->after('estado')->constrained('rol')->nullOnDelete();
        });

        Schema::table('zona_delivery', function (Blueprint $table) {
            $table->dropUnique(['nombre']);
            $table->softDeletes();
        });

        Schema::dropIfExists('compra_proveedor');
        Schema::dropIfExists('proveedor');

        Schema::table('pedido', function (Blueprint $table) {
            $table->dropColumn('tiempo_espera_min');
        });
        Schema::table('pedido', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'en_preparacion', 'listo', 'entregado'])->default('pendiente')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pedido', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'en_preparacion', 'listo', 'entregado', 'anulado'])->default('pendiente')->change();
        });
        Schema::table('pedido', function (Blueprint $table) {
            $table->unsignedInteger('tiempo_espera_min')->nullable();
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

        Schema::table('zona_delivery', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->unique('nombre');
        });

        Schema::table('usuario', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rol_solicitado_id');
            $table->dropColumn('estado');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cambios de base de datos del Sprint 4, con los nombres del diagrama de clases:
 *
 *  - SCRUM-41, 43 y 47 (caja): varias cajas en la misma fecha de trabajo, conteo de billetes y monedas al abrir
 *    y al cerrar, QR en cuenta y quién cerró.
 *  - SCRUM-42 (pago mixto): método "mixto" y los montos en efectivo y por QR de cada pedido.
 *  - SCRUM-39 (recuperar contraseña): correo de la propietaria, solicitudes del personal y clave temporal.
 *  - SCRUM-21 (compras de bebidas): proveedor y compra_proveedor.
 *
 * Los datos que ya existían se conservan: las cajas cerradas quedan "cerradas" y cada pedido se asocia
 * a la caja de su fecha de trabajo.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- Caja ----------
        // Antes solo se permitía una caja por fecha (el índice puede faltar si la migración se deshizo y se repite).
        if (Schema::hasIndex('arqueo_caja', ['fecha_trabajo'], 'unique')) {
            Schema::table('arqueo_caja', fn (Blueprint $table) => $table->dropUnique(['fecha_trabajo']));
        }
        Schema::table('arqueo_caja', function (Blueprint $table) {
            $table->renameColumn('total_ventas_sistema', 'total_recaudado');
            $table->renameColumn('diferencia', 'diferencia_efectivo');
            $table->renameColumn('cerrado_en', 'fecha_hora_cierre');
        });
        Schema::table('arqueo_caja', function (Blueprint $table) {
            $table->enum('estado', ['abierta', 'cerrada'])->default('abierta');
            $table->dateTime('fecha_hora_apertura')->nullable();
            $table->foreignId('usuario_cierre_id')->nullable()->constrained('usuario');
            $table->decimal('saldo_neto', 10, 2)->nullable();
            $table->decimal('efectivo_esperado', 10, 2)->nullable();
            $table->decimal('qr_en_cuenta', 10, 2)->nullable();
            $table->decimal('diferencia_qr', 10, 2)->nullable();
            $table->index('fecha_trabajo');
        });
        DB::table('arqueo_caja')->whereNotNull('fecha_hora_cierre')->update(['estado' => 'cerrada']);

        Schema::create('conteo_caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arqueo_caja_id')->constrained('arqueo_caja')->cascadeOnDelete();
            $table->enum('momento', ['apertura', 'cierre']);
            $table->decimal('denominacion', 6, 2);
            $table->unsignedInteger('cantidad');
            $table->decimal('subtotal', 10, 2);
        });

        // ---------- Pago mixto ----------
        Schema::table('pedido', function (Blueprint $table) {
            $table->enum('metodo_pago', ['efectivo', 'qr', 'mixto'])->nullable()->change();
        });
        Schema::table('pedido', function (Blueprint $table) {
            $table->foreignId('arqueo_caja_id')->nullable()->constrained('arqueo_caja');
            $table->decimal('monto_efectivo', 8, 2)->nullable();
            $table->decimal('monto_qr', 8, 2)->nullable();
        });
        DB::table('pedido')->where('metodo_pago', 'efectivo')->update(['monto_efectivo' => DB::raw('total'), 'monto_qr' => 0]);
        DB::table('pedido')->where('metodo_pago', 'qr')->update(['monto_efectivo' => 0, 'monto_qr' => DB::raw('total')]);
        foreach (DB::table('arqueo_caja')->get(['id', 'fecha_trabajo']) as $caja) {
            DB::table('pedido')->where('fecha_trabajo', $caja->fecha_trabajo)->where('pagado', true)->update(['arqueo_caja_id' => $caja->id]);
        }

        // ---------- Recuperar contraseña ----------
        Schema::table('usuario', function (Blueprint $table) {
            $table->string('email', 100)->nullable()->unique();
            $table->boolean('debe_cambiar_password')->default(false);
        });

        Schema::create('solicitud_recuperacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuario')->cascadeOnDelete();
            $table->dateTime('fecha_solicitud');
            $table->boolean('atendida')->default(false);
            $table->dateTime('fecha_atencion')->nullable();
        });

        // ---------- Compras de bebidas ----------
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
            $table->date('fecha_trabajo')->index();
            $table->string('producto_descripcion', 150);
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 8, 2);
            $table->decimal('total', 10, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_proveedor');
        Schema::dropIfExists('proveedor');
        Schema::dropIfExists('solicitud_recuperacion');

        Schema::table('usuario', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'debe_cambiar_password']);
        });

        DB::table('pedido')->where('metodo_pago', 'mixto')->update(['metodo_pago' => 'efectivo']);
        Schema::table('pedido', function (Blueprint $table) {
            $table->dropConstrainedForeignId('arqueo_caja_id');
            $table->dropColumn(['monto_efectivo', 'monto_qr']);
        });
        Schema::table('pedido', function (Blueprint $table) {
            $table->enum('metodo_pago', ['efectivo', 'qr'])->nullable()->change();
        });

        Schema::dropIfExists('conteo_caja');

        // El modelo anterior admite una sola caja por fecha: no se vuelve a crear el índice único.
        Schema::table('arqueo_caja', function (Blueprint $table) {
            $table->dropIndex(['fecha_trabajo']);
            $table->dropConstrainedForeignId('usuario_cierre_id');
            $table->dropColumn(['estado', 'fecha_hora_apertura', 'saldo_neto', 'efectivo_esperado', 'qr_en_cuenta', 'diferencia_qr']);
        });
        Schema::table('arqueo_caja', function (Blueprint $table) {
            $table->renameColumn('total_recaudado', 'total_ventas_sistema');
            $table->renameColumn('diferencia_efectivo', 'diferencia');
            $table->renameColumn('fecha_hora_cierre', 'cerrado_en');
        });
    }
};

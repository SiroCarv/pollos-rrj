<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cambios de base de datos del Sprint 5, con los nombres del diagrama de clases:
 *
 *  - SCRUM-36 y 46 (anular pedidos): estado "anulado" del pedido.
 *  - SCRUM-34 (arroz agotado): tiempo de espera estimado de cada pedido.
 *  - SCRUM-49 (crear roles): rol.es_base y los módulos a los que accede cada rol (rol_modulo).
 *
 * Los roles que ya existían (propietaria, cajera y cocina) quedan marcados como base y con sus módulos.
 */
return new class extends Migration
{
    /** Módulos de los roles base en el momento de esta migración. */
    private const BASE = [
        'Propietaria' => ['pedidos', 'cocina', 'caja', 'compras', 'menu', 'reportes'],
        'Cajera'      => ['pedidos', 'caja'],
        'Cocina'      => ['cocina'],
    ];

    public function up(): void
    {
        Schema::table('pedido', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'en_preparacion', 'listo', 'entregado', 'anulado'])->default('pendiente')->change();
        });
        Schema::table('pedido', function (Blueprint $table) {
            $table->unsignedInteger('tiempo_espera_min')->nullable();
        });

        Schema::table('rol', function (Blueprint $table) {
            $table->boolean('es_base')->default(false);
        });

        Schema::create('rol_modulo', function (Blueprint $table) {
            $table->foreignId('rol_id')->constrained('rol')->cascadeOnDelete();
            $table->string('modulo', 30);
            $table->primary(['rol_id', 'modulo']);
        });

        foreach (self::BASE as $nombre => $modulos) {
            $id = DB::table('rol')->where('nombre', $nombre)->value('id');
            if (! $id) {
                continue;   // instalación nueva: los crea LoginSeeder
            }
            DB::table('rol')->where('id', $id)->update(['es_base' => true]);
            DB::table('rol_modulo')->insert(array_map(fn ($m) => ['rol_id' => $id, 'modulo' => $m], $modulos));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_modulo');
        Schema::table('rol', function (Blueprint $table) {
            $table->dropColumn('es_base');
        });

        // La versión anterior no conoce "anulado": se conservan los pedidos, pero como no cobrados para que no sumen.
        DB::table('pedido')->where('estado', 'anulado')->update(['estado' => 'entregado', 'pagado' => false]);
        Schema::table('pedido', function (Blueprint $table) {
            $table->dropColumn('tiempo_espera_min');
        });
        Schema::table('pedido', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'en_preparacion', 'listo', 'entregado'])->default('pendiente')->change();
        });
    }
};

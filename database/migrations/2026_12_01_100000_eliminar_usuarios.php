<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Eliminar usuarios desde el panel: quien ya registró ventas, compras o cajas no se puede borrar de la tabla
 * sin perder el historial, así que se marca con la fecha en que se eliminó.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuario', function (Blueprint $table) {
            $table->dateTime('eliminado_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('usuario', function (Blueprint $table) {
            $table->dropColumn('eliminado_en');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas del login según el modelo relacional del proyecto: rol, usuario y usuario_rol.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rol', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 30)->unique();
        });

        Schema::create('usuario', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_completo', 100);
            $table->string('usuario', 50)->unique();
            $table->string('password', 255);          // hash bcrypt, nunca texto plano
            $table->boolean('activo')->default(true);
            $table->dateTime('creado_en')->useCurrent();
        });

        Schema::create('usuario_rol', function (Blueprint $table) {
            $table->foreignId('usuario_id')->constrained('usuario')->cascadeOnDelete();
            $table->foreignId('rol_id')->constrained('rol')->cascadeOnDelete();
            $table->primary(['usuario_id', 'rol_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_rol');
        Schema::dropIfExists('usuario');
        Schema::dropIfExists('rol');
    }
};

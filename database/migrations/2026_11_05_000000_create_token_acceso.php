<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tokens de acceso de la app móvil (RNF-04). Solo se guarda el hash SHA-256: el token en claro
 * se entrega una única vez al iniciar sesión y vive en el celular.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_acceso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuario')->cascadeOnDelete();
            $table->string('dispositivo', 80)->nullable();
            $table->string('token_hash', 64)->unique();
            $table->dateTime('creado_en')->useCurrent();
            $table->dateTime('ultimo_uso')->nullable();
            $table->dateTime('expira_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_acceso');
    }
};

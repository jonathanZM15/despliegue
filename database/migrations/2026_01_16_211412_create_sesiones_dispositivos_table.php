<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sesiones_dispositivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->onDelete('cascade');
            $table->string('token_id')->unique(); // ID del token de Sanctum
            $table->string('dispositivo')->nullable(); // Nombre del dispositivo
            $table->string('plataforma')->nullable(); // iOS, Android, Web
            $table->string('modelo')->nullable(); // iPhone 14, Samsung S23, etc
            $table->string('ip_address', 45)->nullable();
            $table->string('ubicacion')->nullable(); // Ciudad, País
            $table->timestamp('ultimo_acceso')->nullable();
            $table->boolean('es_actual')->default(false); // Si es la sesión actual
            $table->timestamps();
            
            // Índices
            $table->index(['usuario_id', 'ultimo_acceso']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesiones_dispositivos');
    }
};

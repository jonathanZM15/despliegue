<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabla para tickets de soporte (consultas y reportes de problemas de usuarios)
     */
    public function up(): void
    {
        Schema::create('tickets_soporte', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('usuario_id');
            $table->enum('tipo', ['consulta', 'problema'])->default('consulta');
            $table->string('categoria', 50)->nullable();
            $table->enum('prioridad', ['baja', 'media', 'alta'])->default('media');
            $table->string('asunto', 255);
            $table->text('mensaje');
            $table->text('pasos_reproducir')->nullable(); // Para reportes de problemas
            $table->json('screenshots')->nullable(); // URLs de capturas
            $table->json('device_info')->nullable(); // Info del dispositivo
            $table->string('email_contacto', 255)->nullable();
            $table->enum('estado', ['abierto', 'en_progreso', 'resuelto', 'cerrado'])->default('abierto');
            $table->unsignedBigInteger('agente_id')->nullable(); // Agente asignado
            $table->text('respuesta_agente')->nullable();
            $table->timestamp('fecha_asignacion')->nullable();
            $table->timestamp('fecha_resolucion')->nullable();
            $table->timestamps();

            $table->foreign('usuario_id')->references('id')->on('usuarios')->onDelete('cascade');
            $table->foreign('agente_id')->references('id')->on('usuarios')->onDelete('set null');

            $table->index(['usuario_id', 'estado']);
            $table->index(['agente_id', 'estado']);
            $table->index(['tipo', 'estado', 'prioridad']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets_soporte');
    }
};

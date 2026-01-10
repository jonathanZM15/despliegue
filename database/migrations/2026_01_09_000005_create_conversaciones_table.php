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
        Schema::create('conversaciones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('usuario1_id')->unsigned();
            $table->bigInteger('usuario2_id')->unsigned();
            $table->bigInteger('ultimo_mensaje_id')->unsigned()->nullable();
            $table->boolean('activa')->default(true);           // Se desactiva si se hace unmatch
            $table->timestamps();

            // Foreign keys
            $table->foreign('usuario1_id')->references('id')->on('usuarios')->onDelete('cascade');
            $table->foreign('usuario2_id')->references('id')->on('usuarios')->onDelete('cascade');

            // Único: solo una conversación entre dos usuarios
            $table->unique(['usuario1_id', 'usuario2_id']);

            // Índices
            $table->index('usuario1_id');
            $table->index('usuario2_id');
            $table->index('activa');
            $table->index('updated_at'); // Para ordenar por más reciente
        });

        // Agregar la FK de ultimo_mensaje después de crear la tabla mensajes
        // (ya existe la tabla mensajes, pero el campo es nullable así que no hay problema)
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversaciones');
    }
};

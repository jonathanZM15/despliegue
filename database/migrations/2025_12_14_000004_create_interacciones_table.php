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
        Schema::create('interacciones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('usuario_origen_id');
            $table->unsignedBigInteger('usuario_destino_id');
            $table->enum('tipo', ['like', 'dislike', 'superlike']);
            $table->boolean('es_match')->default(false);
            $table->timestamp('fecha_match')->nullable();
            $table->timestamps();

            // Claves foráneas con eliminación en cascada
            $table->foreign('usuario_origen_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            $table->foreign('usuario_destino_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            // Constraint: Un usuario no puede interactuar dos veces con el mismo perfil
            $table->unique(['usuario_origen_id', 'usuario_destino_id']);

            // Índices para optimizar búsquedas
            $table->index('usuario_origen_id');
            $table->index('usuario_destino_id');
            $table->index('tipo');
            $table->index('es_match');
            $table->index('fecha_match');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interacciones');
    }
};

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
        Schema::create('preferencias', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('usuario_id');
            $table->integer('edad_minima')->default(18);
            $table->integer('edad_maxima')->default(99);
            $table->integer('distancia_max_km')->default(50);
            $table->enum('genero_interes', ['hombre', 'mujer', 'todos']);
            $table->timestamps();

            // Clave foránea con eliminación en cascada
            $table->foreign('usuario_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            // Índices para optimizar búsquedas
            $table->index('usuario_id');
            $table->index('edad_minima');
            $table->index('edad_maxima');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('preferencias');
    }
};

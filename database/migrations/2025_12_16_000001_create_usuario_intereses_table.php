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
        Schema::create('usuario_intereses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('usuario_id');
            $table->string('interes', 50);
            $table->timestamps();

            // Clave foránea con eliminación en cascada
            $table->foreign('usuario_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            // Índices para optimizar búsquedas
            $table->index('usuario_id');
            $table->index('interes');

            // Evitar duplicados de usuario-interés
            $table->unique(['usuario_id', 'interes']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuario_intereses');
    }
};

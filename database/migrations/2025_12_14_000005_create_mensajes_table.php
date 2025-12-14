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
        Schema::create('mensajes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('emisor_id');
            $table->unsignedBigInteger('receptor_id');
            $table->text('contenido');
            $table->boolean('leido')->default(false);
            $table->timestamps();

            // Claves foráneas con eliminación en cascada
            $table->foreign('emisor_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            $table->foreign('receptor_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            // Índices para optimizar búsquedas
            $table->index('emisor_id');
            $table->index('receptor_id');
            $table->index('leido');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mensajes');
    }
};

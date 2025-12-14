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
        Schema::create('reportes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('usuario_reportante_id');
            $table->unsignedBigInteger('usuario_reportado_id');
            $table->string('motivo');
            $table->text('descripcion')->nullable();
            $table->enum('estado', ['pendiente', 'revisado', 'bloqueado'])->default('pendiente');
            $table->timestamps();

            // Claves foráneas con eliminación en cascada
            $table->foreign('usuario_reportante_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            $table->foreign('usuario_reportado_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            // Índices para optimizar búsquedas
            $table->index('usuario_reportante_id');
            $table->index('usuario_reportado_id');
            $table->index('estado');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reportes');
    }
};

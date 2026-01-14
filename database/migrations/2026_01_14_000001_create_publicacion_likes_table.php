<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publicacion_likes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('foto_usuario_id');
            $table->unsignedBigInteger('usuario_id');
            $table->timestamps();

            $table->foreign('foto_usuario_id')
                ->references('id')
                ->on('fotos_usuarios')
                ->onDelete('cascade');

            $table->foreign('usuario_id')
                ->references('id')
                ->on('usuarios')
                ->onDelete('cascade');

            $table->unique(['foto_usuario_id', 'usuario_id']);
            $table->index('foto_usuario_id');
            $table->index('usuario_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publicacion_likes');
    }
};

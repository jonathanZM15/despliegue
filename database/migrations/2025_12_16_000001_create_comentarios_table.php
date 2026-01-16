<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comentarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('foto_usuario_id')->constrained('fotos_usuarios')->onDelete('cascade');
            $table->foreignId('usuario_id')->constrained('usuarios')->onDelete('cascade');
            $table->foreignId('comentario_padre_id')->nullable()->constrained('comentarios')->onDelete('cascade');
            $table->text('contenido');
            $table->timestamps();
            
            $table->index(['foto_usuario_id', 'created_at']);
            $table->index(['comentario_padre_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comentarios');
    }
};

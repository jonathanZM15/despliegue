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
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('usuario_id')->unsigned();        // Quién recibe
            $table->bigInteger('usuario_origen_id')->unsigned()->nullable(); // Quién genera (si aplica)
            $table->enum('tipo', [
                'like',           // Alguien te dio like
                'match',          // ¡Match mutuo!
                'mensaje',        // Nuevo mensaje
                'sistema',        // Notificación del sistema
                'reporte',        // Sobre un reporte
                'suspension',     // Cuenta suspendida
            ]);
            $table->string('titulo', 100);
            $table->string('mensaje', 255);
            $table->json('data')->nullable();                    // Datos extra (match_id, etc)
            $table->boolean('leida')->default(false);
            $table->boolean('enviada_push')->default(false);     // Si se envió por FCM
            $table->timestamps();

            // Foreign keys
            $table->foreign('usuario_id')->references('id')->on('usuarios')->onDelete('cascade');
            $table->foreign('usuario_origen_id')->references('id')->on('usuarios')->onDelete('set null');

            // Índices
            $table->index('usuario_id');
            $table->index('tipo');
            $table->index('leida');
            $table->index(['usuario_id', 'leida']); // Para contar no leídas
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};

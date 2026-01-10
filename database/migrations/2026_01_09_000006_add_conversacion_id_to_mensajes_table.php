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
        Schema::table('mensajes', function (Blueprint $table) {
            // Agregar campo conversacion_id después del id
            $table->unsignedBigInteger('conversacion_id')->nullable()->after('id');
            
            // Foreign key (nullable porque mensajes existentes no tendrán conversación)
            $table->foreign('conversacion_id')
                ->references('id')
                ->on('conversaciones')
                ->onDelete('cascade');
            
            // Índice para búsquedas
            $table->index('conversacion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mensajes', function (Blueprint $table) {
            $table->dropForeign(['conversacion_id']);
            $table->dropColumn('conversacion_id');
        });
    }
};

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
        Schema::create('menus', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nombre', 50);           // Ej: "Explorar", "Chat"
            $table->string('codigo', 50)->unique(); // Ej: "EXPLORE", "CHAT"
            $table->string('icono', 50);            // Ej: "search", "chatbubbles"
            $table->string('ruta', 100);            // Ej: "Search", "Chat"
            $table->integer('orden')->default(0);   // Orden en el menú
            $table->boolean('activo')->default(true);
            $table->timestamps();

            // Índices
            $table->index('codigo');
            $table->index('orden');
            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};

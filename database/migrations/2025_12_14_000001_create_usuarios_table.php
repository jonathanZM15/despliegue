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
        Schema::create('usuarios', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nombre', 100);
            $table->string('correo', 150)->unique();
            $table->string('contrasena');
            $table->date('fecha_nacimiento');
            $table->enum('genero', ['hombre', 'mujer', 'otro']);
            $table->text('biografia')->nullable();
            $table->decimal('latitud', 10, 8)->nullable();
            $table->decimal('longitud', 11, 8)->nullable();
            $table->string('fcm_token')->nullable();
            $table->boolean('esta_activo')->default(true);
            $table->timestamps();

            // Índices para optimizar búsquedas
            $table->index('correo');
            $table->index('genero');
            $table->index('fecha_nacimiento');
            $table->index('esta_activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};

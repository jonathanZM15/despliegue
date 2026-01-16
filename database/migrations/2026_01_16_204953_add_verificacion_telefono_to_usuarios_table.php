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
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('telefono', 20)->nullable()->after('correo');
            $table->boolean('cuenta_verificada')->default(false)->after('esta_activo');
            $table->string('codigo_verificacion', 6)->nullable()->after('cuenta_verificada');
            $table->timestamp('codigo_verificacion_expira')->nullable()->after('codigo_verificacion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn(['telefono', 'cuenta_verificada', 'codigo_verificacion', 'codigo_verificacion_expira']);
        });
    }
};

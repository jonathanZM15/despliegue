<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Agrega campos para la gestión de estado del personal de soporte
     */
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // Estado de disponibilidad del soporte
            $table->enum('soporte_estado', ['activo', 'ocupado', 'pausado'])->default('activo')->after('permisos_solicitados_at');
            $table->boolean('soporte_sonido_reportes')->default(true)->after('soporte_estado');
            $table->boolean('soporte_auto_asignacion')->default(true)->after('soporte_sonido_reportes');
            $table->timestamp('soporte_ultimo_estado_at')->nullable()->after('soporte_auto_asignacion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn([
                'soporte_estado',
                'soporte_sonido_reportes',
                'soporte_auto_asignacion',
                'soporte_ultimo_estado_at',
            ]);
        });
    }
};

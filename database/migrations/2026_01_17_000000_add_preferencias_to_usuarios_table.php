<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Agrega campos de preferencias de usuario para la app
     */
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // Preferencias de privacidad/visibilidad
            $table->boolean('mostrar_ubicacion')->default(true)->after('login_alerts_enabled');
            $table->boolean('notificaciones_activas')->default(true)->after('mostrar_ubicacion');
            $table->boolean('mostrar_en_linea')->default(true)->after('notificaciones_activas');
            
            // Control de permisos del dispositivo (tracking)
            $table->boolean('permiso_ubicacion_concedido')->default(false)->after('mostrar_en_linea');
            $table->boolean('permiso_notificaciones_concedido')->default(false)->after('permiso_ubicacion_concedido');
            $table->boolean('permiso_camara_concedido')->default(false)->after('permiso_notificaciones_concedido');
            $table->boolean('permiso_galeria_concedido')->default(false)->after('permiso_camara_concedido');
            $table->timestamp('permisos_solicitados_at')->nullable()->after('permiso_galeria_concedido');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn([
                'mostrar_ubicacion',
                'notificaciones_activas',
                'mostrar_en_linea',
                'permiso_ubicacion_concedido',
                'permiso_notificaciones_concedido',
                'permiso_camara_concedido',
                'permiso_galeria_concedido',
                'permisos_solicitados_at',
            ]);
        });
    }
};

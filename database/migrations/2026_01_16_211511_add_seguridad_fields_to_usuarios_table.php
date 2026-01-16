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
            // Autenticación de dos factores
            $table->boolean('two_factor_enabled')->default(false);
            $table->string('two_factor_code', 6)->nullable();
            $table->timestamp('two_factor_expires_at')->nullable();
            
            // Desbloqueo biométrico
            $table->boolean('biometric_enabled')->default(false);
            
            // Alertas de seguridad
            $table->boolean('login_alerts_enabled')->default(true);
            
            // Control de cambio de contraseña (cooldown)
            $table->timestamp('ultimo_cambio_password')->nullable();
            $table->integer('intentos_cambio_password')->default(0);
            $table->timestamp('bloqueado_cambio_hasta')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_enabled',
                'two_factor_code',
                'two_factor_expires_at',
                'biometric_enabled',
                'login_alerts_enabled',
                'ultimo_cambio_password',
                'intentos_cambio_password',
                'bloqueado_cambio_hasta'
            ]);
        });
    }
};

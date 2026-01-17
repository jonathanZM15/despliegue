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
            if (!Schema::hasColumn('usuarios', 'suspendido_hasta')) {
                $table->timestamp('suspendido_hasta')->nullable()->after('esta_activo');
                $table->index('suspendido_hasta');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            if (Schema::hasColumn('usuarios', 'suspendido_hasta')) {
                $table->dropIndex(['suspendido_hasta']);
                $table->dropColumn('suspendido_hasta');
            }
        });
    }
};

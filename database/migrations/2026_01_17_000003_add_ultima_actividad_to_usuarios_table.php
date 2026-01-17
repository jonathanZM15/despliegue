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
            if (!Schema::hasColumn('usuarios', 'ultima_actividad')) {
                $table->timestamp('ultima_actividad')->nullable()->after('en_linea');
                $table->index('ultima_actividad');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            if (Schema::hasColumn('usuarios', 'ultima_actividad')) {
                $table->dropIndex(['ultima_actividad']);
                $table->dropColumn('ultima_actividad');
            }
        });
    }
};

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
            if (!Schema::hasColumn('mensajes', 'tipo')) {
                $table->string('tipo', 20)->default('texto')->after('receptor_id');
                $table->index('tipo');
            }
            if (!Schema::hasColumn('mensajes', 'foto_path')) {
                $table->string('foto_path')->nullable()->after('contenido');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mensajes', function (Blueprint $table) {
            if (Schema::hasColumn('mensajes', 'foto_path')) {
                $table->dropColumn('foto_path');
            }
            if (Schema::hasColumn('mensajes', 'tipo')) {
                $table->dropIndex(['tipo']);
                $table->dropColumn('tipo');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('conversaciones', 'bloqueada')) {
                $table->boolean('bloqueada')->default(false)->after('activa');
            }
            if (!Schema::hasColumn('conversaciones', 'bloqueada_por')) {
                $table->unsignedBigInteger('bloqueada_por')->nullable()->after('bloqueada');
            }
            if (!Schema::hasColumn('conversaciones', 'bloqueada_en')) {
                $table->timestamp('bloqueada_en')->nullable()->after('bloqueada_por');
            }
        });
    }

    public function down(): void
    {
        Schema::table('conversaciones', function (Blueprint $table) {
            if (Schema::hasColumn('conversaciones', 'bloqueada_en')) {
                $table->dropColumn('bloqueada_en');
            }
            if (Schema::hasColumn('conversaciones', 'bloqueada_por')) {
                $table->dropColumn('bloqueada_por');
            }
            if (Schema::hasColumn('conversaciones', 'bloqueada')) {
                $table->dropColumn('bloqueada');
            }
        });
    }
};

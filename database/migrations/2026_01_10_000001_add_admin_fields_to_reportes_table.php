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

        // Solo eliminar la columna 'estado' si existe
        if (Schema::hasColumn('reportes', 'estado')) {
            Schema::table('reportes', function (Blueprint $table) {
                $table->dropColumn('estado');
            });
        }

        Schema::table('reportes', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'en_revision', 'resuelto', 'rechazado'])->default('pendiente')->after('descripcion');
            $table->text('notas_admin')->nullable()->after('estado');
            $table->unsignedBigInteger('resuelto_por')->nullable()->after('notas_admin');
            $table->timestamp('resuelto_at')->nullable()->after('resuelto_por');
            
            // Foreign key para resuelto_por
            $table->foreign('resuelto_por')
                ->references('id')
                ->on('usuarios')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reportes', function (Blueprint $table) {
            $table->dropForeign(['resuelto_por']);
            $table->dropColumn(['notas_admin', 'resuelto_por', 'resuelto_at']);
            $table->dropColumn('estado');
        });

        Schema::table('reportes', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'revisado', 'bloqueado'])->default('pendiente');
        });
    }
};

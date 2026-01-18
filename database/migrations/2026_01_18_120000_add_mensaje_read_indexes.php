<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Acelerar conteo y actualización de mensajes no leídos
        DB::statement('CREATE INDEX IF NOT EXISTS mensajes_receptor_leido_idx ON mensajes (receptor_id, leido)');
        DB::statement('CREATE INDEX IF NOT EXISTS mensajes_conversacion_receptor_leido_idx ON mensajes (conversacion_id, receptor_id, leido)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS mensajes_receptor_leido_idx');
        DB::statement('DROP INDEX IF EXISTS mensajes_conversacion_receptor_leido_idx');
    }
};

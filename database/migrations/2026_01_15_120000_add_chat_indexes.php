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
        // Interacciones: acelerar verificación de match
        DB::statement('CREATE INDEX IF NOT EXISTS interacciones_match_idx ON interacciones (usuario_origen_id, usuario_destino_id, tipo, es_match)');

        // Mensajes: acelerar lecturas por conversación
        DB::statement('CREATE INDEX IF NOT EXISTS mensajes_conversacion_id_id_idx ON mensajes (conversacion_id, id)');
        DB::statement('CREATE INDEX IF NOT EXISTS mensajes_conversacion_id_created_at_idx ON mensajes (conversacion_id, created_at)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS interacciones_match_idx');
        DB::statement('DROP INDEX IF EXISTS mensajes_conversacion_id_id_idx');
        DB::statement('DROP INDEX IF EXISTS mensajes_conversacion_id_created_at_idx');
    }
};

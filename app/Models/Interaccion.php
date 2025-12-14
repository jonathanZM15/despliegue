<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Interaccion extends Model
{
    protected $table = 'interacciones';

    protected $fillable = [
        'usuario_origen_id',
        'usuario_destino_id',
        'tipo',
        'es_match',
        'fecha_match',
    ];

    protected $casts = [
        'es_match' => 'boolean',
        'fecha_match' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relaciones
    public function usuario_origen()
    {
        return $this->belongsTo(Usuario::class, 'usuario_origen_id');
    }

    public function usuario_destino()
    {
        return $this->belongsTo(Usuario::class, 'usuario_destino_id');
    }
}

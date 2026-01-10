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
    public function usuarioOrigen()
    {
        return $this->belongsTo(Usuario::class, 'usuario_origen_id');
    }

    public function usuarioDestino()
    {
        return $this->belongsTo(Usuario::class, 'usuario_destino_id');
    }

    // Alias para compatibilidad
    public function usuario_origen()
    {
        return $this->usuarioOrigen();
    }

    public function usuario_destino()
    {
        return $this->usuarioDestino();
    }

    // Scopes
    public function scopeLikes($query)
    {
        return $query->where('tipo', 'like');
    }

    public function scopeMatches($query)
    {
        return $query->where('es_match', true);
    }

    public function scopeDelUsuario($query, $usuarioId)
    {
        return $query->where('usuario_origen_id', $usuarioId);
    }

    public function scopeParaUsuario($query, $usuarioId)
    {
        return $query->where('usuario_destino_id', $usuarioId);
    }
}

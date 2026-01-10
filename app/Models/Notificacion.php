<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    protected $table = 'notificaciones';

    protected $fillable = [
        'usuario_id',
        'usuario_origen_id',
        'tipo',
        'titulo',
        'mensaje',
        'data',
        'leida',
        'enviada_push',
    ];

    protected $casts = [
        'data' => 'array',
        'leida' => 'boolean',
        'enviada_push' => 'boolean',
    ];

    // Relaciones
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function usuarioOrigen()
    {
        return $this->belongsTo(Usuario::class, 'usuario_origen_id');
    }

    // Scopes
    public function scopeNoLeidas($query)
    {
        return $query->where('leida', false);
    }

    public function scopeDelUsuario($query, $usuarioId)
    {
        return $query->where('usuario_id', $usuarioId);
    }

    public function scopeRecientes($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function scopePorTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    // Métodos
    public function marcarComoLeida()
    {
        $this->leida = true;
        $this->save();
        return $this;
    }
}

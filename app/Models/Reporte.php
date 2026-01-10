<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reporte extends Model
{
    protected $table = 'reportes';

    protected $fillable = [
        'usuario_reportante_id',
        'usuario_reportado_id',
        'motivo',
        'descripcion',
        'estado',
        'notas_admin',
        'resuelto_por',
        'resuelto_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'resuelto_at' => 'datetime',
    ];

    // Relaciones
    public function usuario_reportante()
    {
        return $this->belongsTo(Usuario::class, 'usuario_reportante_id');
    }

    public function usuario_reportado()
    {
        return $this->belongsTo(Usuario::class, 'usuario_reportado_id');
    }

    // Alias más amigables
    public function reportante()
    {
        return $this->belongsTo(Usuario::class, 'usuario_reportante_id');
    }

    public function reportado()
    {
        return $this->belongsTo(Usuario::class, 'usuario_reportado_id');
    }

    public function resueltoPor()
    {
        return $this->belongsTo(Usuario::class, 'resuelto_por');
    }

    // Scopes
    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeEnRevision($query)
    {
        return $query->where('estado', 'en_revision');
    }

    public function scopeResueltos($query)
    {
        return $query->where('estado', 'resuelto');
    }
}

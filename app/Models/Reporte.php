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
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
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
}

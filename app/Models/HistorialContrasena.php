<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistorialContrasena extends Model
{
    protected $table = 'historial_contrasenas';

    protected $fillable = [
        'usuario_id',
        'ip_address',
        'user_agent',
        'fecha_cambio',
    ];

    protected $casts = [
        'fecha_cambio' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relación con usuario
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

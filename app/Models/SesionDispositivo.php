<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesionDispositivo extends Model
{
    protected $table = 'sesiones_dispositivos';

    protected $fillable = [
        'usuario_id',
        'token_id',
        'dispositivo',
        'plataforma',
        'modelo',
        'ip_address',
        'ubicacion',
        'ultimo_acceso',
        'es_actual',
    ];

    protected $casts = [
        'ultimo_acceso' => 'datetime',
        'es_actual' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relación con usuario
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Preferencia extends Model
{
    protected $table = 'preferencias';

    protected $fillable = [
        'usuario_id',
        'edad_minima',
        'edad_maxima',
        'distancia_max_km',
        'genero_interes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relación
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mensaje extends Model
{
    protected $table = 'mensajes';

    protected $fillable = [
        'conversacion_id',
        'emisor_id',
        'receptor_id',
        'contenido',
        'leido',
    ];

    protected $casts = [
        'leido' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relaciones
    public function conversacion()
    {
        return $this->belongsTo(Conversacion::class, 'conversacion_id');
    }

    public function emisor()
    {
        return $this->belongsTo(Usuario::class, 'emisor_id');
    }

    public function receptor()
    {
        return $this->belongsTo(Usuario::class, 'receptor_id');
    }
}

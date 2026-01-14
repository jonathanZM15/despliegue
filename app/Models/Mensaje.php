<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Mensaje extends Model
{
    protected $table = 'mensajes';

    protected $fillable = [
        'conversacion_id',
        'emisor_id',
        'receptor_id',
        'tipo',
        'foto_path',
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

    public function setContenidoAttribute($value)
    {
        if ($value === null) {
            $this->attributes['contenido'] = null;
            return;
        }

        $this->attributes['contenido'] = Crypt::encryptString((string) $value);
    }

    public function getContenidoAttribute($value)
    {
        if ($value === null) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            // Compatibilidad con mensajes antiguos sin cifrar
            return $value;
        }
    }
}

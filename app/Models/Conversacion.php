<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversacion extends Model
{
    protected $table = 'conversaciones';

    protected $fillable = [
        'usuario1_id',
        'usuario2_id',
        'ultimo_mensaje_id',
        'activa',
        'bloqueada',
        'bloqueada_por',
        'bloqueada_en',
    ];

    protected $casts = [
        'activa' => 'boolean',
        'bloqueada' => 'boolean',
        'bloqueada_en' => 'datetime',
    ];

    // Relaciones
    public function usuario1()
    {
        return $this->belongsTo(Usuario::class, 'usuario1_id');
    }

    public function usuario2()
    {
        return $this->belongsTo(Usuario::class, 'usuario2_id');
    }

    public function mensajes()
    {
        return $this->hasMany(Mensaje::class, 'conversacion_id');
    }

    public function ultimoMensaje()
    {
        return $this->belongsTo(Mensaje::class, 'ultimo_mensaje_id');
    }

    // Scopes
    public function scopeActivas($query)
    {
        return $query->where('activa', true);
    }

    public function scopeDelUsuario($query, $usuarioId)
    {
        return $query->where('usuario1_id', $usuarioId)
            ->orWhere('usuario2_id', $usuarioId);
    }

    public function scopeRecientes($query)
    {
        return $query->orderBy('updated_at', 'desc');
    }

    // Métodos
    public function getOtroUsuario($usuarioId)
    {
        return $this->usuario1_id == $usuarioId 
            ? $this->usuario2 
            : $this->usuario1;
    }

    public function getOtroUsuarioId($usuarioId)
    {
        return $this->usuario1_id == $usuarioId 
            ? $this->usuario2_id 
            : $this->usuario1_id;
    }

    /**
     * Buscar o crear conversación entre dos usuarios
     */
    public static function buscarOCrear($usuario1Id, $usuario2Id)
    {
        // Ordenar IDs para consistencia
        $ids = [$usuario1Id, $usuario2Id];
        sort($ids);

        $conv = self::where('usuario1_id', $ids[0])
            ->where('usuario2_id', $ids[1])
            ->first();

        if ($conv) {
            if (!$conv->activa || ($conv->bloqueada ?? false)) {
                $conv->activa = true;
                $conv->bloqueada = false;
                $conv->bloqueada_por = null;
                $conv->bloqueada_en = null;
                $conv->save();
            }
            return $conv;
        }

        return self::create([
            'usuario1_id' => $ids[0],
            'usuario2_id' => $ids[1],
            'activa' => true,
            'bloqueada' => false,
        ]);
    }
}

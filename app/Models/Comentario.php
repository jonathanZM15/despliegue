<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comentario extends Model
{
    protected $table = 'comentarios';

    protected $fillable = [
        'foto_usuario_id',
        'usuario_id',
        'comentario_padre_id',
        'contenido',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function publicacion()
    {
        return $this->belongsTo(FotoUsuario::class, 'foto_usuario_id');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function padre()
    {
        return $this->belongsTo(Comentario::class, 'comentario_padre_id');
    }

    public function respuestas()
    {
        return $this->hasMany(Comentario::class, 'comentario_padre_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicacionLike extends Model
{
    protected $table = 'publicacion_likes';

    protected $fillable = [
        'foto_usuario_id',
        'usuario_id',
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
}

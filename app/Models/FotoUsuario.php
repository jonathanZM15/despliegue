<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FotoUsuario extends Model
{
    protected $table = 'fotos_usuarios';

    protected $fillable = [
        'usuario_id',
        'ruta_foto',
        'es_principal',
        'orden',
        'descripcion',
    ];

    protected $casts = [
        'es_principal' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relación
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function likes()
    {
        return $this->hasMany(PublicacionLike::class, 'foto_usuario_id');
    }

    public function comentarios()
    {
        return $this->hasMany(Comentario::class, 'foto_usuario_id');
    }

    public function favoritos()
    {
        return $this->hasMany(Favorito::class, 'foto_usuario_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Usuario extends Model
{
    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'correo',
        'contrasena',
        'fecha_nacimiento',
        'genero',
        'biografia',
        'foto',
        'latitud',
        'longitud',
        'ciudad',
        'fcm_token',
        'esta_activo',
    ];

    protected $hidden = [
        'contrasena',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'latitud' => 'float',
        'longitud' => 'float',
        'esta_activo' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relaciones
    public function roles()
    {
        return $this->belongsToMany(Rol::class, 'rol_usuario', 'usuario_id', 'rol_id');
    }

    public function fotos()
    {
        return $this->hasMany(FotoUsuario::class, 'usuario_id');
    }

    public function preferencias()
    {
        return $this->hasOne(Preferencia::class, 'usuario_id');
    }

    public function intereses()
    {
        return $this->hasMany(UsuarioInteres::class, 'usuario_id');
    }

    public function interacciones_origen()
    {
        return $this->hasMany(Interaccion::class, 'usuario_origen_id');
    }

    public function interacciones_destino()
    {
        return $this->hasMany(Interaccion::class, 'usuario_destino_id');
    }

    public function mensajes_enviados()
    {
        return $this->hasMany(Mensaje::class, 'emisor_id');
    }

    public function mensajes_recibidos()
    {
        return $this->hasMany(Mensaje::class, 'receptor_id');
    }

    public function reportes_realizados()
    {
        return $this->hasMany(Reporte::class, 'usuario_reportante_id');
    }

    public function reportes_recibidos()
    {
        return $this->hasMany(Reporte::class, 'usuario_reportado_id');
    }

    public function matches()
    {
        return $this->hasManyThrough(
            Interaccion::class,
            Interaccion::class,
            'usuario_origen_id',
            'usuario_destino_id',
            'id',
            'usuario_origen_id'
        )->where('es_match', true);
    }
}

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
        'en_linea',
    ];

    protected $hidden = [
        'contrasena',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'latitud' => 'float',
        'longitud' => 'float',
        'esta_activo' => 'boolean',
        'en_linea' => 'boolean',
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

    // ============ NUEVAS RELACIONES PARA PERMISOS ============

    public function permisos()
    {
        return $this->belongsToMany(Permiso::class, 'usuario_permiso', 'usuario_id', 'permiso_id')
            ->withPivot('activo')
            ->withTimestamps();
    }

    public function permisosActivos()
    {
        return $this->permisos()->wherePivot('activo', true);
    }

    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'usuario_id');
    }

    public function notificacionesNoLeidas()
    {
        return $this->notificaciones()->where('leida', false);
    }

    public function conversaciones()
    {
        return Conversacion::where('usuario1_id', $this->id)
            ->orWhere('usuario2_id', $this->id);
    }

    // ============ MÉTODOS AUXILIARES DE PERMISOS ============

    /**
     * Verificar si el usuario tiene un permiso específico
     */
    public function tienePermiso($codigoPermiso)
    {
        return $this->permisosActivos()
            ->where('codigo', $codigoPermiso)
            ->exists();
    }

    /**
     * Verificar si el usuario tiene acceso a un menú
     */
    public function tieneAccesoMenu($codigoMenu)
    {
        return $this->permisosActivos()
            ->whereHas('menu', function ($query) use ($codigoMenu) {
                $query->where('codigo', $codigoMenu);
            })
            ->exists();
    }

    /**
     * Obtener los menús a los que tiene acceso
     */
    public function getMenusPermitidos()
    {
        $permisosActivos = $this->permisosActivos()->with('menu')->get();
        
        return $permisosActivos->pluck('menu')
            ->unique('id')
            ->sortBy('orden')
            ->values();
    }

    /**
     * Verificar si es administrador
     */
    public function esAdmin()
    {
        return $this->roles()->where('nombre', 'administrador')->exists();
    }

    /**
     * Verificar si es soporte
     */
    public function esSoporte()
    {
        return $this->roles()->where('nombre', 'soporte')->exists();
    }
}

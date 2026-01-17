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
        'suspendido_hasta',
        'en_linea',
        'ultima_actividad',
        'telefono',
        'codigo_pais_iso',
        'cuenta_verificada',
        'codigo_verificacion',
        'codigo_verificacion_expira',
        // Campos de seguridad
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at',
        'biometric_enabled',
        'login_alerts_enabled',
        'ultimo_cambio_password',
        'intentos_cambio_password',
        'bloqueado_cambio_hasta',
        // Campos de preferencias
        'mostrar_ubicacion',
        'notificaciones_activas',
        'mostrar_en_linea',
        'permiso_ubicacion_concedido',
        'permiso_notificaciones_concedido',
        'permiso_camara_concedido',
        'permiso_galeria_concedido',
        'permisos_solicitados_at',
        // Campos de configuración de soporte
        'soporte_estado',
        'soporte_sonido_reportes',
        'soporte_auto_asignacion',
        'soporte_ultimo_estado_at',
    ];

    protected $hidden = [
        'contrasena',
        'codigo_verificacion',
        'codigo_verificacion_expira',
        'two_factor_code',
        'two_factor_expires_at',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'latitud' => 'float',
        'longitud' => 'float',
        'esta_activo' => 'boolean',
        'suspendido_hasta' => 'datetime',
        'en_linea' => 'boolean',
        'ultima_actividad' => 'datetime',
        'cuenta_verificada' => 'boolean',
        'codigo_verificacion_expira' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'two_factor_expires_at' => 'datetime',
        'biometric_enabled' => 'boolean',
        'login_alerts_enabled' => 'boolean',
        'ultimo_cambio_password' => 'datetime',
        'bloqueado_cambio_hasta' => 'datetime',
        'mostrar_ubicacion' => 'boolean',
        'notificaciones_activas' => 'boolean',
        'mostrar_en_linea' => 'boolean',
        'permiso_ubicacion_concedido' => 'boolean',
        'permiso_notificaciones_concedido' => 'boolean',
        'permiso_camara_concedido' => 'boolean',
        'permiso_galeria_concedido' => 'boolean',
        'permisos_solicitados_at' => 'datetime',
        'soporte_sonido_reportes' => 'boolean',
        'soporte_auto_asignacion' => 'boolean',
        'soporte_ultimo_estado_at' => 'datetime',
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

    public function historialContrasenas()
    {
        return $this->hasMany(HistorialContrasena::class, 'usuario_id');
    }

    public function sesionesDispositivos()
    {
        return $this->hasMany(SesionDispositivo::class, 'usuario_id');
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

    /**
     * Obtener el estado de conexión del usuario
     * - 'hidden' = usuario tiene desactivado mostrar_en_linea (privacidad)
     * - 'online' = en_linea es true (está activo en la app ahora)
     * - 'away' = última actividad hace menos de 15 minutos
     * - 'offline' = última actividad hace más de 15 minutos o nunca
     */
    public function getEstadoConexion()
    {
        // Si el usuario tiene desactivada la opción de mostrar estado en línea
        // mostrar estado oculto (gris)
        if (!$this->mostrar_en_linea) {
            return 'hidden';
        }

        // Si está marcado como en línea, está online
        if ($this->en_linea) {
            return 'online';
        }

        // Si tiene última actividad registrada
        if ($this->ultima_actividad) {
            $minutosDesdeUltimaActividad = now()->diffInMinutes($this->ultima_actividad);
            
            // Si hace menos de 15 minutos, está ausente
            if ($minutosDesdeUltimaActividad <= 15) {
                return 'away';
            }
        }

        // De lo contrario, está desconectado
        return 'offline';
    }
}

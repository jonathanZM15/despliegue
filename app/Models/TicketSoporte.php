<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketSoporte extends Model
{
    use HasFactory;

    protected $table = 'tickets_soporte';

    protected $fillable = [
        'usuario_id',
        'tipo',
        'categoria',
        'prioridad',
        'asunto',
        'mensaje',
        'pasos_reproducir',
        'screenshots',
        'device_info',
        'email_contacto',
        'estado',
        'agente_id',
        'respuesta_agente',
        'fecha_asignacion',
        'fecha_resolucion',
    ];

    protected $casts = [
        'screenshots' => 'array',
        'device_info' => 'array',
        'fecha_asignacion' => 'datetime',
        'fecha_resolucion' => 'datetime',
    ];

    /**
     * Usuario que creó el ticket
     */
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Agente asignado al ticket
     */
    public function agente()
    {
        return $this->belongsTo(Usuario::class, 'agente_id');
    }

    /**
     * Scope para tickets abiertos
     */
    public function scopeAbiertos($query)
    {
        return $query->whereIn('estado', ['abierto', 'en_progreso']);
    }

    /**
     * Scope para tickets por tipo
     */
    public function scopeTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Scope para tickets por prioridad
     */
    public function scopePrioridad($query, $prioridad)
    {
        return $query->where('prioridad', $prioridad);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordReset extends Model
{
    protected $table = 'password_resets';

    protected $fillable = [
        'correo',
        'codigo',
        'expires_at',
        'usado',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'usado' => 'boolean',
    ];

    /**
     * Verificar si el código ha expirado
     */
    public function isExpired(): bool
    {
        return now()->isAfter($this->expires_at);
    }

    /**
     * Verificar si el código es válido (no expirado y no usado)
     */
    public function isValid(): bool
    {
        return !$this->isExpired() && !$this->usado;
    }
}

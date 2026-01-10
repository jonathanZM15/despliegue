<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permiso extends Model
{
    protected $table = 'permisos';

    protected $fillable = [
        'menu_id',
        'nombre',
        'codigo',
        'descripcion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    // Relaciones
    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function usuarios()
    {
        return $this->belongsToMany(Usuario::class, 'usuario_permiso', 'permiso_id', 'usuario_id')
            ->withPivot('activo')
            ->withTimestamps();
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopePorMenu($query, $menuId)
    {
        return $query->where('menu_id', $menuId);
    }
}

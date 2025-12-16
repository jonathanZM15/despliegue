<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UsuarioInteres extends Model
{
    protected $table = 'usuario_intereses';

    protected $fillable = [
        'usuario_id',
        'interes',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

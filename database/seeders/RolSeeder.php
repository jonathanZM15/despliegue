<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Rol;

class RolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'nombre' => 'usuario',
                'descripcion' => 'Usuario regular con acceso a funcionalidades estándar'
            ],
            [
                'nombre' => 'administrador',
                'descripcion' => 'Administrador con acceso completo al sistema'
            ]
        ];

        foreach ($roles as $rol) {
            Rol::firstOrCreate(
                ['nombre' => $rol['nombre']],
                ['descripcion' => $rol['descripcion']]
            );
        }
    }
}

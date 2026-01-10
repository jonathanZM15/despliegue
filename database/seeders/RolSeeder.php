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
                'nombre' => 'administrador',
                'descripcion' => 'Administrador con acceso completo al sistema. Puede gestionar usuarios, permisos, ver reportes y tiene acceso a todas las funcionalidades.'
            ],
            [
                'nombre' => 'usuario',
                'descripcion' => 'Usuario regular de la app. Puede explorar perfiles, dar likes, hacer match, chatear con matches y reportar usuarios/problemas.'
            ],
            [
                'nombre' => 'soporte',
                'descripcion' => 'Personal de soporte. Puede explorar la app, ver y gestionar reportes de usuarios, y ver su perfil.'
            ],
        ];

        foreach ($roles as $rol) {
            Rol::firstOrCreate(
                ['nombre' => $rol['nombre']],
                ['descripcion' => $rol['descripcion']]
            );
        }

        $this->command->info('✅ Roles creados: administrador, usuario, soporte');
    }
}

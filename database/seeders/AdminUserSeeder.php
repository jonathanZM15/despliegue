<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Usuario;
use App\Models\Rol;
use App\Services\PermisoService;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder para crear un usuario administrador de prueba
 */
class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Verificar si ya existe
        $existingAdmin = Usuario::where('correo', 'admin@tamats.com')->first();
        
        if ($existingAdmin) {
            $this->command->info('El usuario admin ya existe.');
            return;
        }

        // Crear usuario admin
        $admin = Usuario::create([
            'nombre' => 'Admin TAMATS',
            'correo' => 'admin@tamats.com',
            'contrasena' => Hash::make('admin123'),
            'genero' => 'otro',
            'fecha_nacimiento' => now()->subYears(30),
            'esta_activo' => true,
        ]);

        // Asignar rol y permisos de admin
        $permisoService = app(PermisoService::class);
        $permisoService->asignarRolConPermisos($admin, 'administrador');

        $this->command->info('Usuario admin creado exitosamente!');
        $this->command->info('Correo: admin@tamats.com');
        $this->command->info('Contraseña: admin123');
    }
}

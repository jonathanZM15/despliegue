<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('🚀 INICIANDO SEEDERS DE TAMATS');
        $this->command->info('==============================');
        $this->command->info('');

        // 1. Crear roles (administrador, usuario, soporte)
        $this->call(RolSeeder::class);

        // 2. Crear menús de la aplicación
        $this->call(MenuSeeder::class);

        // 3. Crear permisos asociados a cada menú
        $this->call(PermisoSeeder::class);

        // 4. Configurar permisos por defecto para cada rol
        $this->call(RolPermisoDefaultSeeder::class);

        $this->command->info('');
        $this->command->info('✅ SEEDERS COMPLETADOS');
        $this->command->info('');
    }
}

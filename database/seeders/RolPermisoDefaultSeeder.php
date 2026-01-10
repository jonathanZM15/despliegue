<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Rol;
use App\Models\Permiso;
use Illuminate\Support\Facades\DB;

class RolPermisoDefaultSeeder extends Seeder
{
    /**
     * Asigna los permisos por defecto a cada rol.
     * Esto se usa como plantilla cuando se crea un nuevo usuario.
     */
    public function run(): void
    {
        // Permisos por rol (códigos de permiso)
        $permisosRol = [
            'administrador' => [
                // Admin tiene TODOS los permisos
                'HOME.VIEW',
                'EXPLORE.VIEW', 'EXPLORE.LIKE', 'EXPLORE.DISLIKE',
                'MATCH.VIEW', 'MATCH.DELETE',
                'CHAT.VIEW', 'CHAT.SEND',
                'PROFILE.VIEW', 'PROFILE.EDIT', 'PROFILE.REPORT',
                'REPORTS.VIEW', 'REPORTS.RESOLVE', 'REPORTS.SUSPEND',
                'ADMIN.VIEW', 'ADMIN.USERS', 'ADMIN.PERMISSIONS', 'ADMIN.ROLES', 'ADMIN.STATS',
            ],
            'usuario' => [
                // Usuario normal - funcionalidades básicas de citas
                'HOME.VIEW',
                'EXPLORE.VIEW', 'EXPLORE.LIKE', 'EXPLORE.DISLIKE',
                'MATCH.VIEW', 'MATCH.DELETE',
                'CHAT.VIEW', 'CHAT.SEND',
                'PROFILE.VIEW', 'PROFILE.EDIT', 'PROFILE.REPORT',
            ],
            'soporte' => [
                // Soporte - explorar, reportes, y perfil
                'HOME.VIEW',
                'EXPLORE.VIEW',
                'PROFILE.VIEW', 'PROFILE.EDIT',
                'REPORTS.VIEW', 'REPORTS.RESOLVE', 'REPORTS.SUSPEND',
            ],
        ];

        // Crear tabla de permisos por defecto de rol (referencia)
        // Esta tabla no existe en BD, pero la lógica se usará en el servicio
        
        $this->command->info('');
        $this->command->info('📋 PERMISOS POR ROL:');
        $this->command->info('==================');

        foreach ($permisosRol as $rolNombre => $codigos) {
            $this->command->info('');
            $this->command->info("🔹 {$rolNombre}:");
            foreach ($codigos as $codigo) {
                $this->command->info("   ✓ {$codigo}");
            }
        }

        $this->command->info('');
        $this->command->info('✅ Los permisos se asignarán automáticamente al crear usuarios.');
        
        // Guardar configuración en caché o config para uso posterior
        $configPath = config_path('permisos_rol.php');
        $configContent = "<?php\n\nreturn " . var_export($permisosRol, true) . ";\n";
        file_put_contents($configPath, $configContent);
        
        $this->command->info('✅ Configuración guardada en config/permisos_rol.php');
    }
}

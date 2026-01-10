<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;
use App\Models\Permiso;

class PermisoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtener menús
        $menus = Menu::all()->keyBy('codigo');

        $permisos = [
            // ============ HOME ============
            [
                'menu_codigo' => 'HOME',
                'nombre' => 'Ver inicio',
                'codigo' => 'HOME.VIEW',
                'descripcion' => 'Acceso a la pantalla de inicio',
            ],

            // ============ EXPLORAR ============
            [
                'menu_codigo' => 'EXPLORE',
                'nombre' => 'Ver perfiles',
                'codigo' => 'EXPLORE.VIEW',
                'descripcion' => 'Ver perfiles de otros usuarios',
            ],
            [
                'menu_codigo' => 'EXPLORE',
                'nombre' => 'Dar like',
                'codigo' => 'EXPLORE.LIKE',
                'descripcion' => 'Dar like a perfiles',
            ],
            [
                'menu_codigo' => 'EXPLORE',
                'nombre' => 'Dar dislike',
                'codigo' => 'EXPLORE.DISLIKE',
                'descripcion' => 'Dar dislike/pasar perfiles',
            ],

            // ============ MATCHES ============
            [
                'menu_codigo' => 'MATCH',
                'nombre' => 'Ver matches',
                'codigo' => 'MATCH.VIEW',
                'descripcion' => 'Ver lista de matches',
            ],
            [
                'menu_codigo' => 'MATCH',
                'nombre' => 'Eliminar match',
                'codigo' => 'MATCH.DELETE',
                'descripcion' => 'Eliminar/deshacer match',
            ],

            // ============ CHAT ============
            [
                'menu_codigo' => 'CHAT',
                'nombre' => 'Ver chats',
                'codigo' => 'CHAT.VIEW',
                'descripcion' => 'Ver lista de conversaciones',
            ],
            [
                'menu_codigo' => 'CHAT',
                'nombre' => 'Enviar mensajes',
                'codigo' => 'CHAT.SEND',
                'descripcion' => 'Enviar mensajes en conversaciones',
            ],

            // ============ PERFIL ============
            [
                'menu_codigo' => 'PROFILE',
                'nombre' => 'Ver perfil',
                'codigo' => 'PROFILE.VIEW',
                'descripcion' => 'Ver su propio perfil',
            ],
            [
                'menu_codigo' => 'PROFILE',
                'nombre' => 'Editar perfil',
                'codigo' => 'PROFILE.EDIT',
                'descripcion' => 'Editar información del perfil',
            ],
            [
                'menu_codigo' => 'PROFILE',
                'nombre' => 'Reportar usuario',
                'codigo' => 'PROFILE.REPORT',
                'descripcion' => 'Reportar a otros usuarios',
            ],

            // ============ REPORTES (SOPORTE/ADMIN) ============
            [
                'menu_codigo' => 'REPORTS',
                'nombre' => 'Ver reportes',
                'codigo' => 'REPORTS.VIEW',
                'descripcion' => 'Ver lista de reportes',
            ],
            [
                'menu_codigo' => 'REPORTS',
                'nombre' => 'Resolver reportes',
                'codigo' => 'REPORTS.RESOLVE',
                'descripcion' => 'Marcar reportes como resueltos',
            ],
            [
                'menu_codigo' => 'REPORTS',
                'nombre' => 'Suspender usuarios',
                'codigo' => 'REPORTS.SUSPEND',
                'descripcion' => 'Suspender usuarios por reportes',
            ],

            // ============ ADMINISTRACIÓN ============
            [
                'menu_codigo' => 'ADMIN',
                'nombre' => 'Ver panel admin',
                'codigo' => 'ADMIN.VIEW',
                'descripcion' => 'Acceso al panel de administración',
            ],
            [
                'menu_codigo' => 'ADMIN',
                'nombre' => 'Gestionar usuarios',
                'codigo' => 'ADMIN.USERS',
                'descripcion' => 'Ver y gestionar usuarios del sistema',
            ],
            [
                'menu_codigo' => 'ADMIN',
                'nombre' => 'Gestionar permisos',
                'codigo' => 'ADMIN.PERMISSIONS',
                'descripcion' => 'Asignar y quitar permisos a usuarios',
            ],
            [
                'menu_codigo' => 'ADMIN',
                'nombre' => 'Gestionar roles',
                'codigo' => 'ADMIN.ROLES',
                'descripcion' => 'Gestionar roles del sistema',
            ],
            [
                'menu_codigo' => 'ADMIN',
                'nombre' => 'Ver estadísticas',
                'codigo' => 'ADMIN.STATS',
                'descripcion' => 'Ver estadísticas y dashboard',
            ],
        ];

        $count = 0;
        foreach ($permisos as $permiso) {
            $menu = $menus->get($permiso['menu_codigo']);
            
            if ($menu) {
                Permiso::firstOrCreate(
                    ['codigo' => $permiso['codigo']],
                    [
                        'menu_id' => $menu->id,
                        'nombre' => $permiso['nombre'],
                        'descripcion' => $permiso['descripcion'],
                        'activo' => true,
                    ]
                );
                $count++;
            }
        }

        $this->command->info("✅ Permisos creados: {$count}");
    }
}

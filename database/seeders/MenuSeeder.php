<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menus = [
            [
                'nombre' => 'Inicio',
                'codigo' => 'HOME',
                'icono' => 'home',
                'ruta' => 'Home',
                'orden' => 1,
                'activo' => true,
            ],
            [
                'nombre' => 'Explorar',
                'codigo' => 'EXPLORE',
                'icono' => 'search',
                'ruta' => 'Search',
                'orden' => 2,
                'activo' => true,
            ],
            [
                'nombre' => 'Matches',
                'codigo' => 'MATCH',
                'icono' => 'heart',
                'ruta' => 'Match',
                'orden' => 3,
                'activo' => true,
            ],
            [
                'nombre' => 'Chat',
                'codigo' => 'CHAT',
                'icono' => 'chatbubbles',
                'ruta' => 'Chat',
                'orden' => 4,
                'activo' => true,
            ],
            [
                'nombre' => 'Perfil',
                'codigo' => 'PROFILE',
                'icono' => 'person',
                'ruta' => 'Profile',
                'orden' => 5,
                'activo' => true,
            ],
            [
                'nombre' => 'Reportes',
                'codigo' => 'REPORTS',
                'icono' => 'alert-circle',
                'ruta' => 'Reports',
                'orden' => 6,
                'activo' => true,
            ],
            [
                'nombre' => 'Administración',
                'codigo' => 'ADMIN',
                'icono' => 'settings',
                'ruta' => 'Admin',
                'orden' => 7,
                'activo' => true,
            ],
        ];

        foreach ($menus as $menu) {
            Menu::firstOrCreate(
                ['codigo' => $menu['codigo']],
                $menu
            );
        }

        $this->command->info('✅ Menús creados: ' . count($menus));
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Usuario;
use App\Models\Rol;
use App\Models\Permiso;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

/**
 * Seeder para crear usuarios de prueba con diferentes roles
 * 
 * Usuarios creados:
 * - admin@tamats.com / admin123 (Administrador)
 * - soporte@tamats.com / soporte123 (Soporte)
 * - usuario@tamats.com / usuario123 (Usuario normal)
 */
class TestUsersSeeder extends Seeder
{
    /**
     * Permisos por rol
     */
    protected $permisosRol = [
        'administrador' => [
            'HOME.VIEW',
            'EXPLORE.VIEW', 'EXPLORE.LIKE', 'EXPLORE.DISLIKE',
            'MATCH.VIEW', 'MATCH.DELETE',
            'CHAT.VIEW', 'CHAT.SEND',
            'PROFILE.VIEW', 'PROFILE.EDIT', 'PROFILE.REPORT',
            'REPORTS.VIEW', 'REPORTS.RESOLVE', 'REPORTS.SUSPEND',
            'ADMIN.VIEW', 'ADMIN.USERS', 'ADMIN.PERMISSIONS', 'ADMIN.ROLES', 'ADMIN.STATS',
        ],
        'soporte' => [
            'HOME.VIEW',
            'EXPLORE.VIEW',
            'PROFILE.VIEW', 'PROFILE.EDIT',
            'REPORTS.VIEW', 'REPORTS.RESOLVE', 'REPORTS.SUSPEND',
        ],
        'usuario' => [
            'HOME.VIEW',
            'EXPLORE.VIEW', 'EXPLORE.LIKE', 'EXPLORE.DISLIKE',
            'MATCH.VIEW', 'MATCH.DELETE',
            'CHAT.VIEW', 'CHAT.SEND',
            'PROFILE.VIEW', 'PROFILE.EDIT', 'PROFILE.REPORT',
        ],
    ];

    /**
     * Usuarios de prueba
     */
    protected $usuarios = [
        [
            'nombre' => 'Admin TAMATS',
            'correo' => 'admin@tamats.com',
            'contrasena' => 'admin123',
            'genero' => 'otro',
            'fecha_nacimiento' => '1994-06-15',
            'rol' => 'administrador',
        ],
        [
            'nombre' => 'Soporte TAMATS',
            'correo' => 'soporte@tamats.com',
            'contrasena' => 'soporte123',
            'genero' => 'mujer',
            'fecha_nacimiento' => '1998-03-22',
            'rol' => 'soporte',
        ],
        [
            'nombre' => 'Usuario Demo',
            'correo' => 'usuario@tamats.com',
            'contrasena' => 'usuario123',
            'genero' => 'hombre',
            'fecha_nacimiento' => '2000-01-10',
            'rol' => 'usuario',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('=== Creando/Actualizando usuarios de prueba ===');
        $this->command->newLine();

        foreach ($this->usuarios as $userData) {
            $this->crearOActualizarUsuario($userData);
        }

        $this->command->newLine();
        $this->command->info('=== Usuarios de prueba listos ===');
        $this->command->newLine();
        $this->command->table(
            ['Rol', 'Correo', 'Contraseña'],
            [
                ['Administrador', 'admin@tamats.com', 'admin123'],
                ['Soporte', 'soporte@tamats.com', 'soporte123'],
                ['Usuario', 'usuario@tamats.com', 'usuario123'],
            ]
        );
    }

    /**
     * Crear o actualizar un usuario de prueba
     */
    protected function crearOActualizarUsuario(array $data): void
    {
        $rolNombre = $data['rol'];
        unset($data['rol']);

        // Buscar usuario existente
        $usuario = Usuario::where('correo', $data['correo'])->first();

        if ($usuario) {
            $this->command->info("✓ Usuario {$data['correo']} ya existe (ID: {$usuario->id})");
        } else {
            // Crear usuario
            $usuario = Usuario::create([
                'nombre' => $data['nombre'],
                'correo' => $data['correo'],
                'contrasena' => Hash::make($data['contrasena']),
                'genero' => $data['genero'],
                'fecha_nacimiento' => $data['fecha_nacimiento'],
                'esta_activo' => true,
            ]);
            $this->command->info("✓ Usuario {$data['correo']} creado (ID: {$usuario->id})");
        }

        // Asignar rol
        $this->asignarRol($usuario, $rolNombre);

        // Asignar permisos
        $this->asignarPermisos($usuario, $rolNombre);
    }

    /**
     * Asignar rol al usuario
     */
    protected function asignarRol(Usuario $usuario, string $rolNombre): void
    {
        $rol = Rol::where('nombre', $rolNombre)->first();

        if (!$rol) {
            $this->command->error("  ✗ Rol '{$rolNombre}' no encontrado");
            return;
        }

        // Sincronizar rol (reemplaza cualquier rol anterior)
        $usuario->roles()->sync([$rol->id]);
        $this->command->info("  → Rol '{$rolNombre}' asignado");
    }

    /**
     * Asignar permisos al usuario según su rol
     */
    protected function asignarPermisos(Usuario $usuario, string $rolNombre): void
    {
        $codigosPermisos = $this->permisosRol[$rolNombre] ?? [];

        if (empty($codigosPermisos)) {
            $this->command->warn("  ⚠ No hay permisos configurados para rol '{$rolNombre}'");
            return;
        }

        // Obtener IDs de permisos
        $permisos = Permiso::whereIn('codigo', $codigosPermisos)->get();

        if ($permisos->count() !== count($codigosPermisos)) {
            $encontrados = $permisos->pluck('codigo')->toArray();
            $faltantes = array_diff($codigosPermisos, $encontrados);
            $this->command->warn("  ⚠ Permisos no encontrados: " . implode(', ', $faltantes));
        }

        // Preparar datos para sync con activo = true
        $permisosConPivot = [];
        foreach ($permisos as $permiso) {
            $permisosConPivot[$permiso->id] = ['activo' => true];
        }

        // Sincronizar permisos
        $usuario->permisos()->sync($permisosConPivot);
        
        $this->command->info("  → {$permisos->count()} permisos asignados");
    }
}

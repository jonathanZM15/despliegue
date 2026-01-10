<?php

namespace App\Services;

use App\Models\Usuario;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PermisoService
{
    /**
     * Obtener permisos por defecto según el rol
     */
    protected function getPermisosDefaultPorRol(string $rolNombre): array
    {
        $config = config('permisos_rol', []);
        return $config[$rolNombre] ?? [];
    }

    /**
     * Asignar permisos por defecto a un usuario según su rol
     */
    public function asignarPermisosDefault(Usuario $usuario): void
    {
        // Obtener el rol del usuario
        $rol = $usuario->roles()->first();
        
        if (!$rol) {
            Log::warning("Usuario {$usuario->id} no tiene rol asignado");
            return;
        }

        // Obtener códigos de permisos para ese rol
        $codigosPermisos = $this->getPermisosDefaultPorRol($rol->nombre);

        if (empty($codigosPermisos)) {
            Log::warning("No hay permisos configurados para el rol: {$rol->nombre}");
            return;
        }

        // Obtener IDs de permisos
        $permisos = Permiso::whereIn('codigo', $codigosPermisos)->pluck('id');

        // Sincronizar permisos (con activo = true)
        $permisosConPivot = [];
        foreach ($permisos as $permisoId) {
            $permisosConPivot[$permisoId] = ['activo' => true];
        }

        $usuario->permisos()->sync($permisosConPivot);

        Log::info("Permisos asignados a usuario {$usuario->id} (rol: {$rol->nombre}): " . count($permisos));
    }

    /**
     * Asignar rol a usuario y sus permisos por defecto
     */
    public function asignarRolConPermisos(Usuario $usuario, string $rolNombre): void
    {
        $rol = Rol::where('nombre', $rolNombre)->first();

        if (!$rol) {
            throw new \Exception("Rol no encontrado: {$rolNombre}");
        }

        // Asignar rol
        $usuario->roles()->sync([$rol->id]);

        // Asignar permisos por defecto
        $this->asignarPermisosDefault($usuario);
    }

    /**
     * Obtener menús y permisos del usuario para el frontend
     */
    public function obtenerMenusYPermisos(Usuario $usuario): array
    {
        // Obtener permisos activos del usuario
        $permisosUsuario = $usuario->permisosActivos()
            ->with('menu')
            ->get();

        // Agrupar permisos por menú
        $menuPermisos = [];
        $menusUnicos = [];

        foreach ($permisosUsuario as $permiso) {
            $menu = $permiso->menu;
            
            if (!$menu || !$menu->activo) continue;

            $menuCodigo = $menu->codigo;

            if (!isset($menuPermisos[$menuCodigo])) {
                $menuPermisos[$menuCodigo] = [];
                $menusUnicos[$menuCodigo] = [
                    'id' => $menu->id,
                    'nombre' => $menu->nombre,
                    'codigo' => $menu->codigo,
                    'icono' => $menu->icono,
                    'ruta' => $menu->ruta,
                    'orden' => $menu->orden,
                ];
            }

            $menuPermisos[$menuCodigo][] = [
                'id' => $permiso->id,
                'codigo' => $permiso->codigo,
                'nombre' => $permiso->nombre,
            ];
        }

        // Ordenar menús
        uasort($menusUnicos, fn($a, $b) => $a['orden'] <=> $b['orden']);

        // Construir respuesta
        $menus = [];
        foreach ($menusUnicos as $codigo => $menu) {
            $menu['permisos'] = $menuPermisos[$codigo];
            $menus[] = $menu;
        }

        // Lista plana de códigos de permisos (para verificaciones rápidas)
        $codigosPermisos = $permisosUsuario->pluck('codigo')->toArray();

        return [
            'menus' => $menus,
            'permisos' => $codigosPermisos,
        ];
    }

    /**
     * Verificar si usuario tiene un permiso específico
     */
    public function tienePermiso(Usuario $usuario, string $codigoPermiso): bool
    {
        return $usuario->tienePermiso($codigoPermiso);
    }

    /**
     * Activar o desactivar un permiso para un usuario
     */
    public function togglePermiso(Usuario $usuario, int $permisoId, bool $activo): bool
    {
        $existe = $usuario->permisos()->where('permiso_id', $permisoId)->exists();

        if ($existe) {
            // Actualizar
            $usuario->permisos()->updateExistingPivot($permisoId, ['activo' => $activo]);
        } else {
            // Crear
            $usuario->permisos()->attach($permisoId, ['activo' => $activo]);
        }

        Log::info("Permiso {$permisoId} para usuario {$usuario->id}: " . ($activo ? 'activado' : 'desactivado'));

        return true;
    }

    /**
     * Actualizar múltiples permisos de un usuario
     */
    public function actualizarPermisos(Usuario $usuario, array $permisos): void
    {
        // permisos = [permiso_id => activo, ...]
        foreach ($permisos as $permisoId => $activo) {
            $this->togglePermiso($usuario, $permisoId, $activo);
        }
    }

    /**
     * Obtener todos los permisos agrupados por menú (para panel admin)
     */
    public function obtenerTodosLosPermisos(): array
    {
        $menus = Menu::activos()
            ->ordenado()
            ->with(['permisos' => function ($query) {
                $query->where('activo', true);
            }])
            ->get();

        return $menus->map(function ($menu) {
            return [
                'id' => $menu->id,
                'nombre' => $menu->nombre,
                'codigo' => $menu->codigo,
                'icono' => $menu->icono,
                'permisos' => $menu->permisos->map(function ($permiso) {
                    return [
                        'id' => $permiso->id,
                        'codigo' => $permiso->codigo,
                        'nombre' => $permiso->nombre,
                        'descripcion' => $permiso->descripcion,
                    ];
                }),
            ];
        })->toArray();
    }

    /**
     * Obtener permisos de un usuario específico (para panel admin)
     */
    public function obtenerPermisosDeUsuario(Usuario $usuario): array
    {
        $todosPermisos = Permiso::activos()->get();
        $permisosUsuario = $usuario->permisos()->get()->keyBy('id');

        return $todosPermisos->map(function ($permiso) use ($permisosUsuario) {
            $permisoUsuario = $permisosUsuario->get($permiso->id);
            
            return [
                'id' => $permiso->id,
                'codigo' => $permiso->codigo,
                'nombre' => $permiso->nombre,
                'menu_id' => $permiso->menu_id,
                'activo' => $permisoUsuario ? $permisoUsuario->pivot->activo : false,
            ];
        })->toArray();
    }
}

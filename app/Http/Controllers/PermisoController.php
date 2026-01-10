<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Permiso;
use App\Models\Menu;
use App\Services\PermisoService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PermisoController extends Controller
{
    protected PermisoService $permisoService;

    public function __construct(PermisoService $permisoService)
    {
        $this->permisoService = $permisoService;
    }

    /**
     * Obtener menús y permisos del usuario actual
     * GET /api/mis-permisos
     */
    public function misPermisos(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no identificado',
            ], 401);
        }

        $usuario = Usuario::find($usuarioId);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado',
            ], 404);
        }

        $data = $this->permisoService->obtenerMenusYPermisos($usuario);

        // Agregar info del rol
        $rol = $usuario->roles()->first();

        return response()->json([
            'success' => true,
            'data' => [
                'rol' => $rol ? [
                    'id' => $rol->id,
                    'nombre' => $rol->nombre,
                ] : null,
                'menus' => $data['menus'],
                'permisos' => $data['permisos'],
            ],
        ]);
    }

    /**
     * Verificar si tiene un permiso específico
     * GET /api/verificar-permiso/{codigo}
     */
    public function verificarPermiso(Request $request, string $codigo): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'tiene_permiso' => false,
            ], 401);
        }

        $usuario = Usuario::find($usuarioId);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'tiene_permiso' => false,
            ], 404);
        }

        $tienePermiso = $this->permisoService->tienePermiso($usuario, $codigo);

        return response()->json([
            'success' => true,
            'tiene_permiso' => $tienePermiso,
            'codigo' => $codigo,
        ]);
    }

    // ============ ENDPOINTS ADMIN ============

    /**
     * Obtener todos los permisos del sistema (para admin)
     * GET /api/admin/permisos
     */
    public function index(Request $request): JsonResponse
    {
        // Verificar que sea admin
        if (!$this->esAdmin($request)) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado',
            ], 403);
        }

        $permisos = $this->permisoService->obtenerTodosLosPermisos();

        return response()->json([
            'success' => true,
            'data' => $permisos,
        ]);
    }

    /**
     * Obtener permisos de un usuario específico
     * GET /api/admin/usuarios/{id}/permisos
     */
    public function permisosDeUsuario(Request $request, int $id): JsonResponse
    {
        if (!$this->esAdmin($request)) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado',
            ], 403);
        }

        $usuario = Usuario::with('roles')->find($id);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado',
            ], 404);
        }

        $permisos = $this->permisoService->obtenerPermisosDeUsuario($usuario);
        $menuPermisos = $this->permisoService->obtenerTodosLosPermisos();

        return response()->json([
            'success' => true,
            'data' => [
                'usuario' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'correo' => $usuario->correo,
                    'rol' => $usuario->roles->first(),
                ],
                'menus' => $menuPermisos,
                'permisos_usuario' => $permisos,
            ],
        ]);
    }

    /**
     * Actualizar permiso de un usuario (toggle)
     * PUT /api/admin/usuarios/{id}/permisos/{permisoId}
     */
    public function actualizarPermiso(Request $request, int $id, int $permisoId): JsonResponse
    {
        if (!$this->esAdmin($request)) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado',
            ], 403);
        }

        $request->validate([
            'activo' => 'required|boolean',
        ]);

        $usuario = Usuario::find($id);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado',
            ], 404);
        }

        $this->permisoService->togglePermiso($usuario, $permisoId, $request->activo);

        return response()->json([
            'success' => true,
            'message' => 'Permiso actualizado correctamente',
        ]);
    }

    /**
     * Actualizar múltiples permisos de un usuario
     * PUT /api/admin/usuarios/{id}/permisos
     */
    public function actualizarPermisos(Request $request, int $id): JsonResponse
    {
        if (!$this->esAdmin($request)) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado',
            ], 403);
        }

        $request->validate([
            'permisos' => 'required|array',
            'permisos.*' => 'boolean',
        ]);

        $usuario = Usuario::find($id);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado',
            ], 404);
        }

        $this->permisoService->actualizarPermisos($usuario, $request->permisos);

        return response()->json([
            'success' => true,
            'message' => 'Permisos actualizados correctamente',
        ]);
    }

    /**
     * Verificar si el usuario actual es admin
     */
    protected function esAdmin(Request $request): bool
    {
        $usuarioId = $request->input('usuario_id');
        
        if (!$usuarioId) return false;

        $usuario = Usuario::find($usuarioId);
        
        return $usuario && $usuario->esAdmin();
    }
}

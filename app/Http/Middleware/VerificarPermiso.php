<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Usuario;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para verificar permisos de usuario
 * Verifica que el usuario tenga el permiso requerido para acceder a la ruta
 */
class VerificarPermiso
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permiso  El código del permiso requerido
     */
    public function handle(Request $request, Closure $next, string $permiso): Response
    {
        $usuarioId = $request->input('usuario_id') ?? $request->route('usuarioId');
        
        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no identificado'
            ], 401);
        }

        $usuario = Usuario::find($usuarioId);
        
        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Verificar si está activo
        if ($usuario->estado !== 'activo') {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no activo'
            ], 403);
        }

        // Verificar permiso
        if (!$usuario->tienePermiso($permiso)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para realizar esta acción',
                'permiso_requerido' => $permiso
            ], 403);
        }

        return $next($request);
    }
}

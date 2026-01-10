<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Usuario;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para verificar acceso a menú
 * Verifica que el usuario tenga acceso al menú requerido
 */
class VerificarMenu
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $menu  El código del menú requerido
     */
    public function handle(Request $request, Closure $next, string $menu): Response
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

        // Verificar acceso al menú
        if (!$usuario->tieneMenu($menu)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes acceso a esta sección',
                'menu_requerido' => $menu
            ], 403);
        }

        return $next($request);
    }
}

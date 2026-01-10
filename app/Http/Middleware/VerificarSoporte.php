<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Usuario;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para verificar que el usuario sea soporte o administrador
 */
class VerificarSoporte
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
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

        if (!$usuario->esSoporte() && !$usuario->esAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Se requieren permisos de soporte o administrador'
            ], 403);
        }

        return $next($request);
    }
}

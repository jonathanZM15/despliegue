<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Usuario;
use Illuminate\Http\Request;

class CheckRol
{
    /**
     * Handle an incoming request.
     * 
     * Uso: Route::get('/admin', callback)->middleware('check.rol:administrador');
     * O para múltiples roles: middleware('check.rol:administrador,moderador')
     */
    public function handle(Request $request, Closure $next, ...$rolesPermitidos)
    {
        $usuarioId = $request->usuario_id;

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no autenticado'
            ], 401);
        }

        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Obtener roles del usuario
            $rolesUsuario = $usuario->roles()->pluck('nombre')->toArray();

            // Verificar si el usuario tiene al menos uno de los roles permitidos
            $tieneRol = false;
            foreach ($rolesPermitidos as $rol) {
                if (in_array($rol, $rolesUsuario)) {
                    $tieneRol = true;
                    break;
                }
            }

            if (!$tieneRol) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para acceder a este recurso',
                    'rolesPermitidos' => $rolesPermitidos,
                    'rolesActuales' => $rolesUsuario
                ], 403);
            }

            // Adjuntar información del rol a la request para uso posterior
            $request->merge(['usuarioRoles' => $rolesUsuario]);

            return $next($request);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al validar permisos',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

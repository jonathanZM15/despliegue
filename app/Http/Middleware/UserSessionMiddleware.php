<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserSessionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Obtener usuario_id del header o del body
        $usuarioId = $request->header('X-Usuario-Id') ?? $request->input('usuario_id');

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario ID no proporcionado'
            ], 401);
        }

        // Pasar usuario_id al controlador
        $request->merge(['usuario_id' => $usuarioId]);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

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

        // Validar estado de la cuenta (suspensión temporal / permanente)
        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            if (!$usuario->esta_activo) {
                if ($usuario->suspendido_hasta && Carbon::now()->greaterThanOrEqualTo($usuario->suspendido_hasta)) {
                    // Suspensión vencida -> reactivar automáticamente
                    $usuario->esta_activo = true;
                    $usuario->suspendido_hasta = null;
                    $usuario->save();
                } else {
                    $message = 'Tu cuenta está suspendida';
                    if ($usuario->suspendido_hasta) {
                        $message = 'Tu cuenta está suspendida hasta ' . Carbon::parse($usuario->suspendido_hasta)->toDateTimeString();
                    }

                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 403);
                }
            }
        } catch (\Exception $e) {
            // No exponer detalles internos; si falla el chequeo, bloquear por seguridad.
            return response()->json([
                'success' => false,
                'message' => 'No se pudo validar el estado de la cuenta'
            ], 500);
        }

        // Actualizar última actividad del usuario (throttled para evitar escrituras constantes)
        try {
            $throttleSeconds = 25;
            $cacheKey = "user_last_activity_update:{$usuarioId}";

            if (!Cache::has($cacheKey)) {
                Usuario::where('id', $usuarioId)->update([
                    'ultima_actividad' => now(),
                    'en_linea' => true,
                ]);
                Cache::put($cacheKey, true, $throttleSeconds);
            }
        } catch (\Exception $e) {
            // No bloquear la petición si falla
        }

        return $next($request);
    }
}

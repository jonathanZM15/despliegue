<?php

namespace App\Http\Controllers;

use App\Models\Favorito;
use App\Models\FotoUsuario;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FavoritoController extends Controller
{
    /**
     * Toggle favorito (agregar/quitar)
     */
    public function toggle(Request $request, $publicacionId)
    {
        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required|exists:usuarios,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $publicacion = FotoUsuario::find($publicacionId);
            if (!$publicacion) {
                return response()->json([
                    'success' => false,
                    'message' => 'Publicación no encontrada'
                ], 404);
            }

            $usuarioId = $request->usuario_id;

            $existing = Favorito::where('usuario_id', $usuarioId)
                ->where('foto_usuario_id', $publicacionId)
                ->first();

            $esFavorito = false;
            if ($existing) {
                $existing->delete();
                $esFavorito = false;
            } else {
                Favorito::create([
                    'usuario_id' => $usuarioId,
                    'foto_usuario_id' => $publicacionId,
                ]);
                $esFavorito = true;

                // Notificar al dueño de la publicación (si no es auto-favorito)
                try {
                    if ((int) $publicacion->usuario_id !== (int) $usuarioId) {
                        $origen = Usuario::find($usuarioId);
                        $destino = Usuario::find($publicacion->usuario_id);
                        if ($origen && $destino) {
                            app(NotificacionService::class)->notificarFavoritoPublicacion(
                                $origen, 
                                $destino, 
                                (int) $publicacionId
                            );
                        }
                    }
                } catch (\Exception $e) {
                    // No bloquear el flujo por fallos de notificación
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'publicacion_id' => (int) $publicacionId,
                    'favorito' => $esFavorito,
                    'es_favorito' => $esFavorito,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar favorito',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener favoritos del usuario
     */
    public function index(Request $request)
    {
        $usuarioId = $request->query('usuario_id');

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'usuario_id es requerido'
            ], 400);
        }

        try {
            $favoritos = Favorito::where('usuario_id', $usuarioId)
                ->with(['publicacion.usuario'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($favorito) use ($usuarioId) {
                    $pub = $favorito->publicacion;
                    $usuario = $pub->usuario;
                    
                    $fotoPrincipal = FotoUsuario::where('usuario_id', $usuario->id)
                        ->where('es_principal', true)
                        ->first();

                    // Verificar si el usuario actual dio like
                    $likedByMe = $pub->likes()->where('usuario_id', $usuarioId)->exists();

                    return [
                        'id' => $pub->id,
                        'foto_url' => url('storage/' . $pub->ruta_foto),
                        'descripcion' => $pub->descripcion,
                        'likes_count' => $pub->likes()->count(),
                        'liked_by_me' => $likedByMe,
                        'es_favorito' => true,
                        'comentarios_count' => $pub->comentarios()->count(),
                        'created_at' => $pub->created_at,
                        'favorito_created_at' => $favorito->created_at,
                        'usuario' => [
                            'id' => $usuario->id,
                            'nombre' => $usuario->nombre,
                            'foto_principal' => $fotoPrincipal ? url('storage/' . $fotoPrincipal->ruta_foto) : null,
                        ]
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $favoritos,
                'total' => $favoritos->count()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener favoritos',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Comentario;
use App\Models\Favorito;
use App\Models\FotoUsuario;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ComentarioController extends Controller
{
    /**
     * Obtener comentarios de una publicación
     */
    public function index(Request $request, $publicacionId)
    {
        try {
            $publicacion = FotoUsuario::find($publicacionId);
            if (!$publicacion) {
                return response()->json([
                    'success' => false,
                    'message' => 'Publicación no encontrada'
                ], 404);
            }

            // Obtener comentarios principales (sin padre) con sus respuestas
            $comentarios = Comentario::where('foto_usuario_id', $publicacionId)
                ->whereNull('comentario_padre_id')
                ->with(['usuario', 'respuestas.usuario'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($comentario) {
                    return $this->formatComentario($comentario);
                });

            return response()->json([
                'success' => true,
                'data' => $comentarios,
                'total' => $comentarios->count()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener comentarios',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear un comentario o respuesta
     */
    public function store(Request $request, $publicacionId)
    {
        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required|exists:usuarios,id',
            'contenido' => 'required|string|max:1000',
            'comentario_padre_id' => 'nullable|exists:comentarios,id',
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

            // Si es respuesta, verificar que el comentario padre pertenezca a la misma publicación
            if ($request->comentario_padre_id) {
                $padre = Comentario::find($request->comentario_padre_id);
                if (!$padre || $padre->foto_usuario_id != $publicacionId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Comentario padre inválido'
                    ], 400);
                }
            }

            $comentario = Comentario::create([
                'foto_usuario_id' => $publicacionId,
                'usuario_id' => $request->usuario_id,
                'comentario_padre_id' => $request->comentario_padre_id,
                'contenido' => $request->contenido,
            ]);

            $comentario->load('usuario');

            // Notificar al dueño de la publicación (si no es auto-comentario)
            try {
                if ((int) $publicacion->usuario_id !== (int) $request->usuario_id) {
                    $origen = Usuario::find($request->usuario_id);
                    $destino = Usuario::find($publicacion->usuario_id);
                    if ($origen && $destino) {
                        app(NotificacionService::class)->notificarComentarioPublicacion(
                            $origen, 
                            $destino, 
                            (int) $publicacionId,
                            $request->contenido
                        );
                    }
                }
            } catch (\Exception $e) {
                // No bloquear el flujo por fallos de notificación
            }

            // Contar total de comentarios
            $totalComentarios = Comentario::where('foto_usuario_id', $publicacionId)->count();

            return response()->json([
                'success' => true,
                'message' => 'Comentario creado',
                'data' => $this->formatComentario($comentario),
                'total_comentarios' => $totalComentarios
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear comentario',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar un comentario (solo el autor o dueño de la publicación)
     */
    public function destroy(Request $request, $comentarioId)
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
            $comentario = Comentario::with('publicacion')->find($comentarioId);
            if (!$comentario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Comentario no encontrado'
                ], 404);
            }

            $usuarioId = $request->usuario_id;
            $esAutor = $comentario->usuario_id == $usuarioId;
            $esDuenoPublicacion = $comentario->publicacion->usuario_id == $usuarioId;

            if (!$esAutor && !$esDuenoPublicacion) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para eliminar este comentario'
                ], 403);
            }

            $publicacionId = $comentario->foto_usuario_id;
            $comentario->delete();

            $totalComentarios = Comentario::where('foto_usuario_id', $publicacionId)->count();

            return response()->json([
                'success' => true,
                'message' => 'Comentario eliminado',
                'total_comentarios' => $totalComentarios
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar comentario',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Formatear comentario para respuesta
     */
    private function formatComentario($comentario)
    {
        $usuario = $comentario->usuario;
        $fotoPrincipal = FotoUsuario::where('usuario_id', $usuario->id)
            ->where('es_principal', true)
            ->first();

        $data = [
            'id' => $comentario->id,
            'contenido' => $comentario->contenido,
            'created_at' => $comentario->created_at,
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'foto_url' => $fotoPrincipal ? url('storage/' . $fotoPrincipal->ruta_foto) : null,
            ],
        ];

        // Agregar respuestas si existen
        if ($comentario->relationLoaded('respuestas') && $comentario->respuestas->count() > 0) {
            $data['respuestas'] = $comentario->respuestas->map(function ($resp) {
                return $this->formatComentario($resp);
            });
        }

        return $data;
    }
}

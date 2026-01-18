<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Interaccion;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Services\NotificacionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class InteraccionController extends Controller
{
    protected NotificacionService $notificacionService;

    public function __construct(NotificacionService $notificacionService)
    {
        $this->notificacionService = $notificacionService;
    }

    /**
     * Helper para generar URL de storage
     */
    protected function storageUrl(?string $path): ?string
    {
        if (!$path) return null;
        
        // Si ya es una URL completa, retornarla
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        
        // Generar URL con la IP del request para que funcione desde dispositivos móviles
        $host = request()->getHost();
        $port = request()->getPort();
        $scheme = request()->getScheme();
        
        // Si el path ya incluye 'storage/', no duplicarlo
        $storagePath = str_starts_with($path, 'storage/') ? $path : 'storage/' . $path;
        
        // Construir URL base
        $baseUrl = "{$scheme}://{$host}";
        if ($port && $port != 80 && $port != 443) {
            $baseUrl .= ":{$port}";
        }
        
        return "{$baseUrl}/{$storagePath}";
    }

    /**
     * Dar like a un usuario
     * POST /api/interacciones/like
     */
    public function like(Request $request): JsonResponse
    {
        $request->validate([
            'usuario_destino_id' => 'required|integer|exists:usuarios,id',
        ]);

        $usuarioOrigenId = $request->input('usuario_id');
        $usuarioDestinoId = $request->usuario_destino_id;

        // No puede darse like a sí mismo
        if ($usuarioOrigenId == $usuarioDestinoId) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes darte like a ti mismo',
            ], 400);
        }

        $usuarioOrigen = Usuario::find($usuarioOrigenId);
        $usuarioDestino = Usuario::find($usuarioDestinoId);

        if (!$usuarioOrigen || !$usuarioDestino) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado',
            ], 404);
        }

        // Verificar si ya existe la interacción
        $interaccionExistente = Interaccion::where('usuario_origen_id', $usuarioOrigenId)
            ->where('usuario_destino_id', $usuarioDestinoId)
            ->first();

        if ($interaccionExistente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya has interactuado con este usuario',
            ], 400);
        }

        // Verificar si hay match (el otro usuario ya dio like)
        $likeReciprocro = Interaccion::where('usuario_origen_id', $usuarioDestinoId)
            ->where('usuario_destino_id', $usuarioOrigenId)
            ->where('tipo', 'like')
            ->first();

        $esMatch = $likeReciprocro !== null;

        DB::beginTransaction();

        try {
            // Crear la interacción
            $interaccion = Interaccion::create([
                'usuario_origen_id' => $usuarioOrigenId,
                'usuario_destino_id' => $usuarioDestinoId,
                'tipo' => 'like',
                'es_match' => $esMatch,
            ]);

            if ($esMatch) {
                // ¡Es un MATCH!
                // Actualizar la interacción recíproca
                $likeReciprocro->update(['es_match' => true]);

                // Crear conversación
                $conversacion = Conversacion::buscarOCrear($usuarioOrigenId, $usuarioDestinoId);

                // Notificar a ambos del match
                $this->notificacionService->notificarMatch(
                    $usuarioOrigen,
                    $usuarioDestino,
                    $interaccion->id,
                    $conversacion->id
                );

                DB::commit();

                return response()->json([
                    'success' => true,
                    'es_match' => true,
                    'message' => '¡Es un match! 🎉',
                    'data' => [
                        'interaccion_id' => $interaccion->id,
                        'conversacion_id' => $conversacion->id,
                        'usuario_match' => [
                            'id' => $usuarioDestino->id,
                            'nombre' => $usuarioDestino->nombre,
                            'foto' => $usuarioDestino->foto,
                        ],
                    ],
                ]);
            } else {
                // Solo like, notificar al destinatario
                $this->notificacionService->notificarLike($usuarioOrigen, $usuarioDestino);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'es_match' => false,
                    'message' => 'Like enviado',
                    'data' => [
                        'interaccion_id' => $interaccion->id,
                    ],
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la interacción: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dar dislike (pasar) a un usuario
     * POST /api/interacciones/dislike
     */
    public function dislike(Request $request): JsonResponse
    {
        $request->validate([
            'usuario_destino_id' => 'required|integer|exists:usuarios,id',
        ]);

        $usuarioOrigenId = $request->input('usuario_id');
        $usuarioDestinoId = $request->usuario_destino_id;

        if ($usuarioOrigenId == $usuarioDestinoId) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes interactuar contigo mismo',
            ], 400);
        }

        // Verificar si ya existe la interacción
        $interaccionExistente = Interaccion::where('usuario_origen_id', $usuarioOrigenId)
            ->where('usuario_destino_id', $usuarioDestinoId)
            ->first();

        if ($interaccionExistente) {
            return response()->json([
                'success' => false,
                'message' => 'Ya has interactuado con este usuario',
            ], 400);
        }

        // Si el usuario destino me dio like antes, esto es una "respuesta" (rechazo)
        $likePrevio = Interaccion::where('usuario_origen_id', $usuarioDestinoId)
            ->where('usuario_destino_id', $usuarioOrigenId)
            ->where('tipo', 'like')
            ->where('es_match', false)
            ->first();

        // Crear la interacción de dislike
        $interaccion = Interaccion::create([
            'usuario_origen_id' => $usuarioOrigenId,
            'usuario_destino_id' => $usuarioDestinoId,
            'tipo' => 'dislike',
            'es_match' => false,
        ]);

        // Notificar al emisor del like si corresponde
        if ($likePrevio) {
            $usuarioQueRechaza = Usuario::find($usuarioOrigenId);
            $usuarioEmisor = Usuario::find($usuarioDestinoId);
            if ($usuarioQueRechaza && $usuarioEmisor) {
                $this->notificacionService->notificarRechazoLike($usuarioQueRechaza, $usuarioEmisor);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pasaste este perfil',
            'data' => [
                'interaccion_id' => $interaccion->id,
            ],
        ]);
    }

    /**
     * Obtener usuarios que me dieron like al PERFIL (y yo no les he respondido)
     * GET /api/interacciones/mis-likes
     * Likes de perfil Y de publicaciones - para la sección de Matches
     * Todos los likes pueden generar match
     */
    public function misLikes(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');
        $resultado = collect();

        // 1. Likes de PERFIL recibidos donde yo NO he interactuado aún
        $likesPerfil = Interaccion::where('usuario_destino_id', $usuarioId)
            ->where('tipo', 'like')
            ->where('es_match', false)
            ->whereNotExists(function ($query) use ($usuarioId) {
                $query->select(DB::raw(1))
                    ->from('interacciones as i2')
                    ->whereColumn('i2.usuario_destino_id', 'interacciones.usuario_origen_id')
                    ->where('i2.usuario_origen_id', $usuarioId);
            })
            ->with('usuarioOrigen:id,nombre,foto,biografia,ciudad,fecha_nacimiento')
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($likesPerfil as $like) {
            $usuario = $like->usuarioOrigen;
            if (!$usuario) continue;
            $resultado->push([
                'id' => $like->id,
                'tipo' => 'perfil',
                'usuario' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'foto' => $usuario->foto,
                    'foto_url' => $this->storageUrl($usuario->foto),
                    'biografia' => $usuario->biografia,
                    'ciudad' => $usuario->ciudad,
                    'edad' => $usuario->fecha_nacimiento 
                        ? \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age 
                        : null,
                ],
                'publicacion_foto' => null,
                'fecha' => $like->created_at->toISOString(),
                'tiempo_relativo' => $like->created_at->diffForHumans(),
            ]);
        }

        // 2. Likes de PUBLICACIONES recibidos
        // Obtener IDs de usuarios con los que YA tengo interacción (para excluirlos)
        $usuariosYaInteractuados = Interaccion::where('usuario_origen_id', $usuarioId)
            ->pluck('usuario_destino_id')
            ->toArray();

        $likesPublicaciones = \App\Models\PublicacionLike::join('fotos_usuarios', 'publicacion_likes.foto_usuario_id', '=', 'fotos_usuarios.id')
            ->where('fotos_usuarios.usuario_id', $usuarioId)
            ->where('publicacion_likes.usuario_id', '!=', $usuarioId)
            ->whereNotIn('publicacion_likes.usuario_id', $usuariosYaInteractuados)
            ->select('publicacion_likes.*', 'fotos_usuarios.ruta_foto as publicacion_foto')
            ->with(['usuario:id,nombre,foto,biografia,ciudad,fecha_nacimiento'])
            ->orderBy('publicacion_likes.created_at', 'desc')
            ->get()
            ->unique('usuario_id'); // Un like por usuario (no repetir si dio like a múltiples fotos)

        foreach ($likesPublicaciones as $like) {
            $usuario = $like->usuario;
            if (!$usuario) continue;
            
            // Evitar duplicados si ya tienen like de perfil
            $yaEnResultado = $resultado->contains(function ($item) use ($usuario) {
                return $item['usuario']['id'] === $usuario->id;
            });
            if ($yaEnResultado) continue;

            $resultado->push([
                'id' => 'pub_' . $like->id,
                'tipo' => 'publicacion',
                'usuario' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'foto' => $usuario->foto,
                    'foto_url' => $this->storageUrl($usuario->foto),
                    'biografia' => $usuario->biografia ?? null,
                    'ciudad' => $usuario->ciudad ?? null,
                    'edad' => $usuario->fecha_nacimiento 
                        ? \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age 
                        : null,
                ],
                'publicacion_foto' => $this->storageUrl($like->publicacion_foto),
                'fecha' => $like->created_at->toISOString(),
                'tiempo_relativo' => $like->created_at->diffForHumans(),
            ]);
        }

        // Ordenar por fecha (más recientes primero)
        $resultado = $resultado->sortByDesc('fecha')->values();

        return response()->json([
            'success' => true,
            'data' => $resultado,
            'count' => $resultado->count(),
        ]);
    }

    /**
     * Obtener notificaciones de interacciones con publicaciones
     * GET /api/interacciones/notificaciones-publicaciones
     * Solo favoritos y comentarios (informativo, sin opción de match)
     */
    public function notificacionesPublicaciones(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');
        $limit = $request->input('limit', 50);

        $resultado = collect();

        // 1. Favoritos en mis publicaciones
        $favoritosPublicaciones = \App\Models\Favorito::join('fotos_usuarios', 'favoritos.foto_usuario_id', '=', 'fotos_usuarios.id')
            ->where('fotos_usuarios.usuario_id', $usuarioId)
            ->where('favoritos.usuario_id', '!=', $usuarioId)
            ->select('favoritos.*', 'fotos_usuarios.ruta_foto as publicacion_foto')
            ->with(['usuario:id,nombre,foto'])
            ->orderBy('favoritos.created_at', 'desc')
            ->limit($limit)
            ->get();

        foreach ($favoritosPublicaciones as $fav) {
            if (!$fav->usuario) continue;
            $resultado->push([
                'id' => 'fav_' . $fav->id,
                'tipo' => 'favorito',
                'icono' => 'bookmark',
                'color' => '#f59e0b',
                'mensaje' => 'guardó tu publicación en favoritos',
                'usuario' => [
                    'id' => $fav->usuario->id,
                    'nombre' => $fav->usuario->nombre,
                    'foto_url' => $this->storageUrl($fav->usuario->foto),
                ],
                'publicacion_foto' => $this->storageUrl($fav->publicacion_foto),
                'fecha' => $fav->created_at->toISOString(),
                'tiempo_relativo' => $fav->created_at->diffForHumans(),
            ]);
        }

        // 2. Comentarios en mis publicaciones
        $comentariosPublicaciones = \App\Models\Comentario::join('fotos_usuarios', 'comentarios.foto_usuario_id', '=', 'fotos_usuarios.id')
            ->where('fotos_usuarios.usuario_id', $usuarioId)
            ->where('comentarios.usuario_id', '!=', $usuarioId)
            ->select('comentarios.*', 'fotos_usuarios.ruta_foto as publicacion_foto')
            ->with(['usuario:id,nombre,foto'])
            ->orderBy('comentarios.created_at', 'desc')
            ->limit($limit)
            ->get();

        foreach ($comentariosPublicaciones as $comentario) {
            if (!$comentario->usuario) continue;
            $resultado->push([
                'id' => 'com_' . $comentario->id,
                'tipo' => 'comentario',
                'icono' => 'chatbubble',
                'color' => '#667eea',
                'mensaje' => 'comentó tu publicación',
                'contenido' => mb_substr($comentario->contenido, 0, 50) . (mb_strlen($comentario->contenido) > 50 ? '...' : ''),
                'usuario' => [
                    'id' => $comentario->usuario->id,
                    'nombre' => $comentario->usuario->nombre,
                    'foto_url' => $this->storageUrl($comentario->usuario->foto),
                ],
                'publicacion_foto' => $this->storageUrl($comentario->publicacion_foto),
                'fecha' => $comentario->created_at->toISOString(),
                'tiempo_relativo' => $comentario->created_at->diffForHumans(),
            ]);
        }

        // Ordenar todo por fecha (más recientes primero)
        $resultado = $resultado->sortByDesc('fecha')->values()->take($limit);

        return response()->json([
            'success' => true,
            'data' => $resultado,
            'count' => $resultado->count(),
        ]);
    }

    /**
     * Obtener mis matches
     * GET /api/interacciones/mis-matches
     * OPTIMIZADO: Una sola consulta para conversaciones
     */
    public function misMatches(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        // Matches donde yo di like
        $matchesOrigen = Interaccion::where('usuario_origen_id', $usuarioId)
            ->where('es_match', true)
            ->with('usuarioDestino:id,nombre,foto,biografia,ciudad,fecha_nacimiento')
            ->get()
            ->map(fn($m) => $m->usuarioDestino);

        // Matches donde yo recibí like
        $matchesDestino = Interaccion::where('usuario_destino_id', $usuarioId)
            ->where('es_match', true)
            ->with('usuarioOrigen:id,nombre,foto,biografia,ciudad,fecha_nacimiento')
            ->get()
            ->map(fn($m) => $m->usuarioOrigen);

        // Unir y eliminar duplicados
        $matches = $matchesOrigen->merge($matchesDestino)->unique('id');
        
        // Obtener TODAS las conversaciones del usuario en una sola consulta
        $matchIds = $matches->pluck('id')->toArray();
        $conversaciones = Conversacion::where(function ($q) use ($usuarioId, $matchIds) {
            $q->where('usuario1_id', $usuarioId)->whereIn('usuario2_id', $matchIds);
        })->orWhere(function ($q) use ($usuarioId, $matchIds) {
            $q->whereIn('usuario1_id', $matchIds)->where('usuario2_id', $usuarioId);
        })->get();
        
        // Crear mapa de usuario_id -> conversacion_id
        $conversacionMap = [];
        foreach ($conversaciones as $conv) {
            $otroId = $conv->usuario1_id == $usuarioId ? $conv->usuario2_id : $conv->usuario1_id;
            $conversacionMap[$otroId] = $conv->id;
        }

        return response()->json([
            'success' => true,
            'data' => $matches->map(function ($usuario) use ($usuarioId, $conversacionMap) {
                return [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'foto' => $usuario->foto,
                    'foto_url' => $this->storageUrl($usuario->foto),
                    'biografia' => $usuario->biografia,
                    'ciudad' => $usuario->ciudad,
                    'edad' => $usuario->fecha_nacimiento 
                        ? \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age 
                        : null,
                    'conversacion_id' => $conversacionMap[$usuario->id] ?? null,
                ];
            })->values(),
            'count' => $matches->count(),
        ]);
    }

    /**
     * Eliminar match (unmatch)
     * DELETE /api/interacciones/match/{usuarioId}
     */
    public function unmatch(Request $request, int $otroUsuarioId): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        DB::beginTransaction();

        try {
            // Eliminar ambas interacciones
            Interaccion::where(function ($q) use ($usuarioId, $otroUsuarioId) {
                $q->where('usuario_origen_id', $usuarioId)
                    ->where('usuario_destino_id', $otroUsuarioId);
            })->orWhere(function ($q) use ($usuarioId, $otroUsuarioId) {
                $q->where('usuario_origen_id', $otroUsuarioId)
                    ->where('usuario_destino_id', $usuarioId);
            })->delete();

            // Eliminar conversación y sus mensajes (limpieza total)
            $conversacion = Conversacion::where(function ($q) use ($usuarioId, $otroUsuarioId) {
                    $q->where('usuario1_id', $usuarioId)->where('usuario2_id', $otroUsuarioId);
                })->orWhere(function ($q) use ($usuarioId, $otroUsuarioId) {
                    $q->where('usuario1_id', $otroUsuarioId)->where('usuario2_id', $usuarioId);
                })
                ->first();

            if ($conversacion) {
                // Borrar mensajes (incluye legacy sin conversacion_id) y sus fotos
                $mensajesQuery = Mensaje::where('conversacion_id', $conversacion->id)
                    ->orWhere(function ($q) use ($usuarioId, $otroUsuarioId) {
                        $q->whereNull('conversacion_id')
                            ->where(function ($q2) use ($usuarioId, $otroUsuarioId) {
                                $q2->where(function ($q3) use ($usuarioId, $otroUsuarioId) {
                                    $q3->where('emisor_id', $usuarioId)->where('receptor_id', $otroUsuarioId);
                                })->orWhere(function ($q3) use ($usuarioId, $otroUsuarioId) {
                                    $q3->where('emisor_id', $otroUsuarioId)->where('receptor_id', $usuarioId);
                                });
                            });
                    });

                $fotoPaths = (clone $mensajesQuery)
                    ->whereNotNull('foto_path')
                    ->pluck('foto_path')
                    ->filter()
                    ->values()
                    ->all();

                if (!empty($fotoPaths)) {
                    Storage::disk('local')->delete($fotoPaths);
                }

                $mensajesQuery->delete();
                $conversacion->delete();
            } else {
                // Si por algún motivo no existe conversación, igual limpiamos mensajes entre ambos
                $mensajesQuery = Mensaje::where(function ($q) use ($usuarioId, $otroUsuarioId) {
                    $q->where('emisor_id', $usuarioId)->where('receptor_id', $otroUsuarioId);
                })->orWhere(function ($q) use ($usuarioId, $otroUsuarioId) {
                    $q->where('emisor_id', $otroUsuarioId)->where('receptor_id', $usuarioId);
                });

                $fotoPaths = (clone $mensajesQuery)
                    ->whereNotNull('foto_path')
                    ->pluck('foto_path')
                    ->filter()
                    ->values()
                    ->all();

                if (!empty($fotoPaths)) {
                    Storage::disk('local')->delete($fotoPaths);
                }

                $mensajesQuery->delete();
            }

            // Limpiar cache de match activo (evita permisos stale por ~60s)
            $ids = [(int) $usuarioId, (int) $otroUsuarioId];
            sort($ids);
            Cache::forget("match_activo:{$ids[0]}:{$ids[1]}");

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Match y chat eliminados correctamente',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar match: ' . $e->getMessage(),
            ], 500);
        }
    }
}

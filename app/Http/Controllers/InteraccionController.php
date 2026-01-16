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
     * Obtener usuarios que me dieron like (y yo no les he respondido)
     * GET /api/interacciones/mis-likes
     */
    public function misLikes(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        // Likes recibidos donde yo NO he interactuado aún
        $likes = Interaccion::where('usuario_destino_id', $usuarioId)
            ->where('tipo', 'like')
            ->where('es_match', false)
            ->whereNotExists(function ($query) use ($usuarioId) {
                $query->select(DB::raw(1))
                    ->from('interacciones as i2')
                    ->whereColumn('i2.usuario_destino_id', 'interacciones.usuario_origen_id')
                    ->where('i2.usuario_origen_id', $usuarioId);
            })
            ->with('usuarioOrigen:id,nombre,foto,biografia,ciudad')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $likes->map(function ($like) {
                return [
                    'id' => $like->id,
                    'usuario' => [
                        'id' => $like->usuarioOrigen->id,
                        'nombre' => $like->usuarioOrigen->nombre,
                        'foto' => $like->usuarioOrigen->foto,
                        'foto_url' => $this->storageUrl($like->usuarioOrigen->foto),
                        'biografia' => $like->usuarioOrigen->biografia,
                        'ciudad' => $like->usuarioOrigen->ciudad,
                    ],
                    'fecha' => $like->created_at->toISOString(),
                    'tiempo_relativo' => $like->created_at->diffForHumans(),
                ];
            }),
            'count' => $likes->count(),
        ]);
    }

    /**
     * Obtener mis matches
     * GET /api/interacciones/mis-matches
     */
    public function misMatches(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        // Matches donde yo di like
        $matchesOrigen = Interaccion::where('usuario_origen_id', $usuarioId)
            ->where('es_match', true)
            ->with('usuarioDestino:id,nombre,foto,biografia,ciudad')
            ->get()
            ->map(fn($m) => $m->usuarioDestino);

        // Matches donde yo recibí like
        $matchesDestino = Interaccion::where('usuario_destino_id', $usuarioId)
            ->where('es_match', true)
            ->with('usuarioOrigen:id,nombre,foto,biografia,ciudad')
            ->get()
            ->map(fn($m) => $m->usuarioOrigen);

        // Unir y eliminar duplicados
        $matches = $matchesOrigen->merge($matchesDestino)->unique('id');

        return response()->json([
            'success' => true,
            'data' => $matches->map(function ($usuario) use ($usuarioId) {
                // Obtener conversación con este match
                $conversacion = Conversacion::where(function ($q) use ($usuarioId, $usuario) {
                    $q->where('usuario1_id', $usuarioId)->where('usuario2_id', $usuario->id);
                })->orWhere(function ($q) use ($usuarioId, $usuario) {
                    $q->where('usuario1_id', $usuario->id)->where('usuario2_id', $usuarioId);
                })->first();

                return [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'foto' => $usuario->foto,
                    'foto_url' => $this->storageUrl($usuario->foto),
                    'biografia' => $usuario->biografia,
                    'ciudad' => $usuario->ciudad,
                    'conversacion_id' => $conversacion?->id,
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

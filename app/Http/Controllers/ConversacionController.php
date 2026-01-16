<?php

namespace App\Http\Controllers;

use App\Jobs\EnviarNotificacionMensaje;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Usuario;
use App\Models\Interaccion;
use App\Services\NotificacionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConversacionController extends Controller
{
    protected NotificacionService $notificacionService;

    public function __construct(NotificacionService $notificacionService)
    {
        $this->notificacionService = $notificacionService;
    }

    /**
     * Obtener mis conversaciones
     * GET /api/conversaciones
     */
    public function index(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        $conversaciones = Conversacion::where(function ($q) use ($usuarioId) {
                $q->where('usuario1_id', $usuarioId)
                    ->orWhere('usuario2_id', $usuarioId);
            })
            ->where('activa', true)
            ->with(['usuario1:id,nombre,foto,en_linea', 'usuario2:id,nombre,foto,en_linea'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $conversaciones->map(function ($conv) use ($usuarioId) {
                $otroUsuario = $conv->getOtroUsuario($usuarioId);
                
                // Obtener último mensaje
                $ultimoMensaje = Mensaje::where('conversacion_id', $conv->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                // Contar mensajes no leídos
                $noLeidos = Mensaje::where('conversacion_id', $conv->id)
                    ->where('receptor_id', $usuarioId)
                    ->where('leido', false)
                    ->count();

                return [
                    'id' => $conv->id,
                    'bloqueada' => (bool) ($conv->bloqueada ?? false),
                    'usuario' => [
                        'id' => $otroUsuario->id,
                        'nombre' => $otroUsuario->nombre,
                        'foto' => $otroUsuario->foto,
                        'foto_url' => $this->storageUrl($otroUsuario->foto),
                        'en_linea' => (bool) ($otroUsuario->en_linea ?? false),
                    ],
                    'ultimo_mensaje' => $ultimoMensaje ? [
                        'tipo' => $ultimoMensaje->tipo ?? 'texto',
                        'contenido' => ($ultimoMensaje->tipo ?? 'texto') === 'foto' ? '📷 Foto' : $ultimoMensaje->contenido,
                        'es_mio' => $ultimoMensaje->emisor_id == $usuarioId,
                        'fecha' => $ultimoMensaje->created_at->toISOString(),
                        'tiempo_relativo' => $ultimoMensaje->created_at->diffForHumans(),
                    ] : null,
                    'no_leidos' => $noLeidos,
                    'updated_at' => $conv->updated_at->toISOString(),
                ];
            }),
        ]);
    }

    private function tieneMatchActivo(int $usuarioA, int $usuarioB): bool
    {
        $ids = [$usuarioA, $usuarioB];
        sort($ids);

        $cacheKey = "match_activo:{$ids[0]}:{$ids[1]}";

        return Cache::remember($cacheKey, 60, function () use ($usuarioA, $usuarioB) {
            $count = Interaccion::where('tipo', 'like')
                ->where('es_match', true)
                ->where(function ($q) use ($usuarioA, $usuarioB) {
                    $q->where('usuario_origen_id', $usuarioA)
                        ->where('usuario_destino_id', $usuarioB)
                        ->orWhere(function ($q) use ($usuarioA, $usuarioB) {
                            $q->where('usuario_origen_id', $usuarioB)
                                ->where('usuario_destino_id', $usuarioA);
                        });
                })
                ->count();

            return $count >= 2;
        });
    }


    /**
     * Obtener mensajes de una conversación
     * GET /api/conversaciones/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        $conversacion = Conversacion::where('id', $id)
            ->where(function ($q) use ($usuarioId) {
                $q->where('usuario1_id', $usuarioId)
                    ->orWhere('usuario2_id', $usuarioId);
            })
            ->first();

        if (!$conversacion) {
            return response()->json([
                'success' => false,
                'message' => 'Conversación no encontrada',
            ], 404);
        }

        if (!$conversacion->activa) {
            return response()->json([
                'success' => false,
                'message' => 'Esta conversación ya no está activa',
            ], 403);
        }

        $otroUsuarioId = $conversacion->getOtroUsuarioId($usuarioId);
        if (!$this->tieneMatchActivo((int) $usuarioId, (int) $otroUsuarioId)) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes ver esta conversación sin un match activo',
            ], 403);
        }

        // Obtener mensajes
        $pagina = (int) $request->input('pagina', 1);
        $porPagina = (int) $request->input('por_pagina', 50);
        $afterId = $request->input('after_id', null);

        if ($afterId !== null) {
            $afterId = (int) $afterId;
            if ($afterId < 0) {
                $afterId = 0;
            }

            // Modo incremental: solo mensajes nuevos
            $mensajes = Mensaje::where('conversacion_id', $id)
                ->where('id', '>', $afterId)
                ->orderBy('created_at', 'asc')
                ->take($porPagina)
                ->get();

            // Marcar como leídos solo los mensajes nuevos recibidos
            $ids = $mensajes
                ->where('receptor_id', (int) $usuarioId)
                ->where('leido', false)
                ->pluck('id')
                ->all();

            if (!empty($ids)) {
                Mensaje::where('conversacion_id', $id)
                    ->where('receptor_id', $usuarioId)
                    ->whereIn('id', $ids)
                    ->update(['leido' => true]);
            }
        } else {
            // Modo paginado tradicional
            $mensajes = Mensaje::where('conversacion_id', $id)
                ->orderBy('created_at', 'desc')
                ->skip(($pagina - 1) * $porPagina)
                ->take($porPagina)
                ->get();

            // Marcar como leídos los mensajes recibidos
            Mensaje::where('conversacion_id', $id)
                ->where('receptor_id', $usuarioId)
                ->where('leido', false)
                ->update(['leido' => true]);
        }

        $otroUsuario = $conversacion->getOtroUsuario($usuarioId);

        return response()->json([
            'success' => true,
            'data' => [
                'conversacion' => [
                    'id' => $conversacion->id,
                    'activa' => $conversacion->activa,
                    'bloqueada' => (bool) ($conversacion->bloqueada ?? false),
                ],
                'usuario' => [
                    'id' => $otroUsuario->id,
                    'nombre' => $otroUsuario->nombre,
                    'foto' => $otroUsuario->foto,
                    'foto_url' => $this->storageUrl($otroUsuario->foto),
                ],
                'mensajes' => $mensajes->map(function ($msg) use ($usuarioId) {
                    return [
                        'id' => $msg->id,
                        'tipo' => $msg->tipo ?? 'texto',
                        'contenido' => $msg->contenido,
                        'foto_url' => ($msg->tipo ?? 'texto') === 'foto'
                            ? (request()->getSchemeAndHttpHost() . '/api/mensajes/' . $msg->id . '/foto?usuario_id=' . $usuarioId)
                            : null,
                        'es_mio' => $msg->emisor_id == $usuarioId,
                        'leido' => $msg->leido,
                        'created_at' => $msg->created_at->toISOString(),
                    ];
                })->when($afterId === null, function ($c) {
                    // En modo paginado tradicional, vienen DESC; invertimos a ASC para UI
                    return $c->reverse()->values();
                }, function ($c) {
                    // En modo incremental ya vienen ASC
                    return $c->values();
                }),
                'pagina' => $pagina,
                'tiene_mas' => $mensajes->count() == $porPagina,
            ],
        ]);
    }

    /**
     * Enviar mensaje en una conversación
     * POST /api/conversaciones/{id}/mensaje
     */
    public function enviarMensaje(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        $conversacion = Conversacion::where('id', $id)
            ->where(function ($q) use ($usuarioId) {
                $q->where('usuario1_id', $usuarioId)
                    ->orWhere('usuario2_id', $usuarioId);
            })
            ->first();

        if (!$conversacion) {
            return response()->json([
                'success' => false,
                'message' => 'Conversación no encontrada',
            ], 404);
        }

        if (!$conversacion->activa) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes enviar mensajes en esta conversación',
            ], 403);
        }

        if ((bool) ($conversacion->bloqueada ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Chat bloqueado',
            ], 403);
        }

        $receptorId = $conversacion->getOtroUsuarioId($usuarioId);

        if (!$this->tieneMatchActivo((int) $usuarioId, (int) $receptorId)) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes chatear sin un match activo',
            ], 403);
        }

        $esFoto = $request->hasFile('foto');
        if ($esFoto) {
            $request->validate([
                'foto' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
            ]);
        } else {
            $request->validate([
                'contenido' => 'required|string|max:1000',
            ]);
        }

        $fotoPath = null;
        $contenido = $esFoto ? '' : (string) $request->input('contenido');
        $tipo = $esFoto ? 'foto' : 'texto';

        if ($esFoto) {
            $archivo = $request->file('foto');
            $nombreArchivo = 'chat_' . $id . '_' . $usuarioId . '_' . time() . '.' . $archivo->getClientOriginalExtension();
            $fotoPath = $archivo->storeAs('chat_fotos', $nombreArchivo); // disk local (privado)
        }

        // Crear mensaje
        $mensaje = Mensaje::create([
            'conversacion_id' => $id,
            'emisor_id' => $usuarioId,
            'receptor_id' => $receptorId,
            'tipo' => $tipo,
            'foto_path' => $fotoPath,
            'contenido' => $contenido,
            'leido' => false,
        ]);

        // Actualizar conversación
        $conversacion->touch(); // Actualiza updated_at

        // Notificar al receptor en segundo plano (no bloquea la respuesta)
        $preview = $esFoto ? '📷 Envió una foto' : $contenido;
        EnviarNotificacionMensaje::dispatch((int) $usuarioId, (int) $receptorId, (int) $id, $preview)
            ->afterResponse();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $mensaje->id,
                'tipo' => $mensaje->tipo ?? 'texto',
                'contenido' => $mensaje->contenido,
                'foto_url' => ($mensaje->tipo ?? 'texto') === 'foto'
                    ? (request()->getSchemeAndHttpHost() . '/api/mensajes/' . $mensaje->id . '/foto?usuario_id=' . $usuarioId)
                    : null,
                'es_mio' => true,
                'leido' => false,
                'created_at' => $mensaje->created_at->toISOString(),
            ],
        ]);
    }

    /**
     * Bloquear chat para ambos usuarios.
     * POST /api/conversaciones/{id}/bloquear
     */
    public function bloquear(Request $request, int $id): JsonResponse
    {
        $usuarioId = (int) $request->input('usuario_id');

        $conversacion = Conversacion::where('id', $id)
            ->where(function ($q) use ($usuarioId) {
                $q->where('usuario1_id', $usuarioId)
                    ->orWhere('usuario2_id', $usuarioId);
            })
            ->first();

        if (!$conversacion || !$conversacion->activa) {
            return response()->json([
                'success' => false,
                'message' => 'Conversación no encontrada',
            ], 404);
        }

        $conversacion->bloqueada = true;
        $conversacion->bloqueada_por = $usuarioId;
        $conversacion->bloqueada_en = now();
        $conversacion->save();

        return response()->json([
            'success' => true,
            'data' => [
                'bloqueada' => true,
            ],
        ]);
    }

    /**
     * Desbloquear chat para ambos usuarios.
     * POST /api/conversaciones/{id}/desbloquear
     */
    public function desbloquear(Request $request, int $id): JsonResponse
    {
        $usuarioId = (int) $request->input('usuario_id');

        $conversacion = Conversacion::where('id', $id)
            ->where(function ($q) use ($usuarioId) {
                $q->where('usuario1_id', $usuarioId)
                    ->orWhere('usuario2_id', $usuarioId);
            })
            ->first();

        if (!$conversacion || !$conversacion->activa) {
            return response()->json([
                'success' => false,
                'message' => 'Conversación no encontrada',
            ], 404);
        }

        $conversacion->bloqueada = false;
        $conversacion->bloqueada_por = null;
        $conversacion->bloqueada_en = null;
        $conversacion->save();

        return response()->json([
            'success' => true,
            'data' => [
                'bloqueada' => false,
            ],
        ]);
    }

    /**
     * Contar mensajes no leídos en todas las conversaciones
     * GET /api/conversaciones/no-leidos
     */
    public function contarNoLeidos(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        $count = Mensaje::where('receptor_id', $usuarioId)
            ->where('leido', false)
            ->count();

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }
}

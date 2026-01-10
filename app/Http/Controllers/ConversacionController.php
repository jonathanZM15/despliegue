<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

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
            ->with(['usuario1:id,nombre,foto', 'usuario2:id,nombre,foto'])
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
                    'usuario' => [
                        'id' => $otroUsuario->id,
                        'nombre' => $otroUsuario->nombre,
                        'foto' => $otroUsuario->foto,
                    ],
                    'ultimo_mensaje' => $ultimoMensaje ? [
                        'contenido' => $ultimoMensaje->contenido,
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

        // Obtener mensajes
        $pagina = $request->input('pagina', 1);
        $porPagina = $request->input('por_pagina', 50);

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

        $otroUsuario = $conversacion->getOtroUsuario($usuarioId);

        return response()->json([
            'success' => true,
            'data' => [
                'conversacion' => [
                    'id' => $conversacion->id,
                    'activa' => $conversacion->activa,
                ],
                'usuario' => [
                    'id' => $otroUsuario->id,
                    'nombre' => $otroUsuario->nombre,
                    'foto' => $otroUsuario->foto,
                ],
                'mensajes' => $mensajes->map(function ($msg) use ($usuarioId) {
                    return [
                        'id' => $msg->id,
                        'contenido' => $msg->contenido,
                        'es_mio' => $msg->emisor_id == $usuarioId,
                        'leido' => $msg->leido,
                        'created_at' => $msg->created_at->toISOString(),
                    ];
                })->reverse()->values(), // Invertir para mostrar más antiguos primero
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
        $request->validate([
            'contenido' => 'required|string|max:1000',
        ]);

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

        $receptorId = $conversacion->getOtroUsuarioId($usuarioId);

        // Crear mensaje
        $mensaje = Mensaje::create([
            'conversacion_id' => $id,
            'emisor_id' => $usuarioId,
            'receptor_id' => $receptorId,
            'contenido' => $request->contenido,
            'leido' => false,
        ]);

        // Actualizar conversación
        $conversacion->touch(); // Actualiza updated_at

        // Notificar al receptor
        $emisor = Usuario::find($usuarioId);
        $receptor = Usuario::find($receptorId);
        
        if ($emisor && $receptor) {
            $preview = strlen($request->contenido) > 50 
                ? substr($request->contenido, 0, 50) . '...' 
                : $request->contenido;
            
            $this->notificacionService->notificarMensaje($emisor, $receptor, $id, $preview);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $mensaje->id,
                'contenido' => $mensaje->contenido,
                'es_mio' => true,
                'leido' => false,
                'created_at' => $mensaje->created_at->toISOString(),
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

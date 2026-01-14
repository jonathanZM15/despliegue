<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificacionController extends Controller
{
    protected NotificacionService $notificacionService;

    public function __construct(NotificacionService $notificacionService)
    {
        $this->notificacionService = $notificacionService;
    }

    /**
     * Obtener notificaciones del usuario
     * GET /api/notificaciones
     */
    public function index(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no identificado',
            ], 401);
        }

        $limit = $request->input('limit', 50);
        $notificaciones = $this->notificacionService->obtenerNotificaciones($usuarioId, $limit);

        return response()->json([
            'success' => true,
            'data' => $notificaciones->map(function ($notif) {
                return [
                    'id' => $notif->id,
                    'tipo' => $notif->tipo,
                    'titulo' => $notif->titulo,
                    'mensaje' => $notif->mensaje,
                    'data' => $notif->data,
                    'leida' => $notif->leida,
                    'usuario_origen' => $notif->usuarioOrigen ? [
                        'id' => $notif->usuarioOrigen->id,
                        'nombre' => $notif->usuarioOrigen->nombre,
                        'foto' => $notif->usuarioOrigen->foto,
                        'foto_url' => $this->storageUrl($notif->usuarioOrigen->foto),
                    ] : null,
                    'created_at' => $notif->created_at->toISOString(),
                    'tiempo_relativo' => $notif->created_at->diffForHumans(),
                ];
            }),
        ]);
    }

    /**
     * Contar notificaciones no leídas
     * GET /api/notificaciones/no-leidas
     */
    public function noLeidas(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'count' => 0,
            ], 401);
        }

        $count = $this->notificacionService->contarNoLeidas($usuarioId);

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * Marcar una notificación como leída
     * POST /api/notificaciones/{id}/leer
     */
    public function marcarLeida(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        $notificacion = Notificacion::where('id', $id)
            ->where('usuario_id', $usuarioId)
            ->first();

        if (!$notificacion) {
            return response()->json([
                'success' => false,
                'message' => 'Notificación no encontrada',
            ], 404);
        }

        $notificacion->marcarComoLeida();

        return response()->json([
            'success' => true,
            'message' => 'Notificación marcada como leída',
        ]);
    }

    /**
     * Marcar todas las notificaciones como leídas
     * POST /api/notificaciones/leer-todas
     */
    public function marcarTodasLeidas(Request $request): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        if (!$usuarioId) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no identificado',
            ], 401);
        }

        $actualizadas = $this->notificacionService->marcarTodasLeidas($usuarioId);

        return response()->json([
            'success' => true,
            'message' => "Se marcaron {$actualizadas} notificaciones como leídas",
            'count' => $actualizadas,
        ]);
    }

    /**
     * Eliminar una notificación
     * DELETE /api/notificaciones/{id}
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $usuarioId = $request->input('usuario_id');

        $notificacion = Notificacion::where('id', $id)
            ->where('usuario_id', $usuarioId)
            ->first();

        if (!$notificacion) {
            return response()->json([
                'success' => false,
                'message' => 'Notificación no encontrada',
            ], 404);
        }

        $notificacion->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notificación eliminada',
        ]);
    }

    /**
     * Actualizar token FCM del usuario
     * POST /api/notificaciones/fcm-token
     */
    public function actualizarFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $usuarioId = $request->input('usuario_id');

        $usuario = Usuario::find($usuarioId);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado',
            ], 404);
        }

        $usuario->update(['fcm_token' => $request->fcm_token]);

        return response()->json([
            'success' => true,
            'message' => 'Token FCM actualizado',
        ]);
    }
}

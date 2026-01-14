<?php

namespace App\Services;

use App\Models\Notificacion;
use App\Models\Usuario;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificacionService
{
    /**
     * Crear y enviar notificación de LIKE
     */
    public function notificarLike(Usuario $usuarioOrigen, Usuario $usuarioDestino)
    {
        $notificacion = $this->crearNotificacion(
            usuarioId: $usuarioDestino->id,
            usuarioOrigenId: $usuarioOrigen->id,
            tipo: 'like',
            titulo: '❤️ ¡Nuevo like!',
            mensaje: "{$usuarioOrigen->nombre} le gustó tu perfil",
            data: [
                'usuario_origen_id' => $usuarioOrigen->id,
                'usuario_origen_nombre' => $usuarioOrigen->nombre,
                'usuario_origen_foto' => $usuarioOrigen->foto,
            ]
        );

        $this->enviarPush($usuarioDestino, $notificacion);

        return $notificacion;
    }

    /**
     * Notificar al emisor que su like fue rechazado (respuesta negativa).
     */
    public function notificarRechazoLike(Usuario $usuarioQueRechaza, Usuario $usuarioEmisor)
    {
        $notificacion = $this->crearNotificacion(
            usuarioId: $usuarioEmisor->id,
            usuarioOrigenId: $usuarioQueRechaza->id,
            tipo: 'like_rechazado',
            titulo: '❌ Solicitud rechazada',
            mensaje: "{$usuarioQueRechaza->nombre} rechazó tu solicitud",
            data: [
                'usuario_id' => $usuarioQueRechaza->id,
                'usuario_nombre' => $usuarioQueRechaza->nombre,
                'usuario_foto' => $usuarioQueRechaza->foto,
            ]
        );

        $this->enviarPush($usuarioEmisor, $notificacion);

        return $notificacion;
    }

    /**
     * Crear y enviar notificación de MATCH (a ambos usuarios)
     */
    public function notificarMatch(Usuario $usuario1, Usuario $usuario2, $matchId = null)
    {
        // Notificación para usuario 1
        $notif1 = $this->crearNotificacion(
            usuarioId: $usuario1->id,
            usuarioOrigenId: $usuario2->id,
            tipo: 'match',
            titulo: '🎉 ¡Es un match!',
            mensaje: "¡{$usuario2->nombre} y tú se gustan! Ya pueden chatear",
            data: [
                'match_id' => $matchId,
                'usuario_id' => $usuario2->id,
                'usuario_nombre' => $usuario2->nombre,
                'usuario_foto' => $usuario2->foto,
            ]
        );

        // Notificación para usuario 2
        $notif2 = $this->crearNotificacion(
            usuarioId: $usuario2->id,
            usuarioOrigenId: $usuario1->id,
            tipo: 'match',
            titulo: '🎉 ¡Es un match!',
            mensaje: "¡{$usuario1->nombre} y tú se gustan! Ya pueden chatear",
            data: [
                'match_id' => $matchId,
                'usuario_id' => $usuario1->id,
                'usuario_nombre' => $usuario1->nombre,
                'usuario_foto' => $usuario1->foto,
            ]
        );

        // Enviar push a ambos
        $this->enviarPush($usuario1, $notif1);
        $this->enviarPush($usuario2, $notif2);

        return [$notif1, $notif2];
    }

    /**
     * Crear y enviar notificación de MENSAJE
     */
    public function notificarMensaje(Usuario $emisor, Usuario $receptor, $conversacionId, $mensajePreview)
    {
        $notificacion = $this->crearNotificacion(
            usuarioId: $receptor->id,
            usuarioOrigenId: $emisor->id,
            tipo: 'mensaje',
            titulo: "💬 {$emisor->nombre}",
            mensaje: $mensajePreview,
            data: [
                'conversacion_id' => $conversacionId,
                'emisor_id' => $emisor->id,
                'emisor_nombre' => $emisor->nombre,
                'emisor_foto' => $emisor->foto,
            ]
        );

        $this->enviarPush($receptor, $notificacion);

        return $notificacion;
    }

    /**
     * Notificación de sistema (reporte resuelto, suspensión, etc.)
     */
    public function notificarSistema(Usuario $usuario, string $titulo, string $mensaje, array $data = [])
    {
        $notificacion = $this->crearNotificacion(
            usuarioId: $usuario->id,
            usuarioOrigenId: null,
            tipo: 'sistema',
            titulo: $titulo,
            mensaje: $mensaje,
            data: $data
        );

        $this->enviarPush($usuario, $notificacion);

        return $notificacion;
    }

    /**
     * Notificar sobre un reporte
     */
    public function notificarReporte(Usuario $usuario, string $titulo, string $mensaje, $reporteId = null)
    {
        return $this->crearNotificacion(
            usuarioId: $usuario->id,
            usuarioOrigenId: null,
            tipo: 'reporte',
            titulo: $titulo,
            mensaje: $mensaje,
            data: ['reporte_id' => $reporteId]
        );
    }

    /**
     * Notificar suspensión de cuenta
     */
    public function notificarSuspension(Usuario $usuario, string $razon, $diasSuspension = null)
    {
        $mensaje = $diasSuspension 
            ? "Tu cuenta ha sido suspendida por {$diasSuspension} días. Razón: {$razon}"
            : "Tu cuenta ha sido suspendida. Razón: {$razon}";

        return $this->crearNotificacion(
            usuarioId: $usuario->id,
            usuarioOrigenId: null,
            tipo: 'suspension',
            titulo: '⚠️ Cuenta suspendida',
            mensaje: $mensaje,
            data: [
                'razon' => $razon,
                'dias' => $diasSuspension,
            ]
        );
    }

    /**
     * Crear notificación en base de datos
     */
    protected function crearNotificacion(
        int $usuarioId,
        ?int $usuarioOrigenId,
        string $tipo,
        string $titulo,
        string $mensaje,
        array $data = []
    ): Notificacion {
        return Notificacion::create([
            'usuario_id' => $usuarioId,
            'usuario_origen_id' => $usuarioOrigenId,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'data' => $data,
            'leida' => false,
            'enviada_push' => false,
        ]);
    }

    /**
     * Enviar notificación push vía FCM
     */
    public function enviarPush(Usuario $usuario, Notificacion $notificacion): bool
    {
        // Si no tiene token FCM, no enviar
        if (empty($usuario->fcm_token)) {
            Log::info("Usuario {$usuario->id} no tiene FCM token, no se envía push");
            return false;
        }

        try {
            // Obtener la clave del servidor FCM desde .env
            $fcmServerKey = config('services.fcm.server_key');

            if (empty($fcmServerKey)) {
                Log::warning('FCM server key no configurada');
                return false;
            }

            $response = Http::withHeaders([
                'Authorization' => 'key=' . $fcmServerKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $usuario->fcm_token,
                'notification' => [
                    'title' => $notificacion->titulo,
                    'body' => $notificacion->mensaje,
                    'sound' => 'default',
                    'badge' => $usuario->notificacionesNoLeidas()->count(),
                ],
                'data' => array_merge($notificacion->data ?? [], [
                    'notificacion_id' => $notificacion->id,
                    'tipo' => $notificacion->tipo,
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ]),
                'priority' => 'high',
            ]);

            if ($response->successful()) {
                $notificacion->update(['enviada_push' => true]);
                Log::info("Push enviada a usuario {$usuario->id}: {$notificacion->titulo}");
                return true;
            } else {
                Log::error("Error al enviar push: " . $response->body());
                return false;
            }

        } catch (\Exception $e) {
            Log::error("Excepción al enviar push: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener notificaciones de un usuario
     */
    public function obtenerNotificaciones(int $usuarioId, int $limit = 50)
    {
        return Notificacion::delUsuario($usuarioId)
            ->recientes()
            ->with('usuarioOrigen:id,nombre,foto')
            ->limit($limit)
            ->get();
    }

    /**
     * Contar notificaciones no leídas
     */
    public function contarNoLeidas(int $usuarioId): int
    {
        return Notificacion::delUsuario($usuarioId)->noLeidas()->count();
    }

    /**
     * Marcar todas como leídas
     */
    public function marcarTodasLeidas(int $usuarioId): int
    {
        return Notificacion::delUsuario($usuarioId)
            ->noLeidas()
            ->update(['leida' => true]);
    }
}

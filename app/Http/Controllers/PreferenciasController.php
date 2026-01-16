<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Traits\RetryDatabaseConnection;

class PreferenciasController extends Controller
{
    use RetryDatabaseConnection;

    /**
     * Obtener las preferencias del usuario
     */
    public function index(Request $request)
    {
        try {
            $usuario_id = $request->query('usuario_id');
            
            if (!$usuario_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID de usuario requerido'
                ], 400);
            }

            $usuario = $this->retryOnDisconnect(function() use ($usuario_id) {
                return Usuario::find($usuario_id);
            });

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'mostrar_ubicacion' => $usuario->mostrar_ubicacion ?? true,
                    'notificaciones_activas' => $usuario->notificaciones_activas ?? true,
                    'mostrar_en_linea' => $usuario->mostrar_en_linea ?? true,
                    'permiso_ubicacion_concedido' => $usuario->permiso_ubicacion_concedido ?? false,
                    'permiso_notificaciones_concedido' => $usuario->permiso_notificaciones_concedido ?? false,
                    'permiso_camara_concedido' => $usuario->permiso_camara_concedido ?? false,
                    'permiso_galeria_concedido' => $usuario->permiso_galeria_concedido ?? false,
                    'permisos_solicitados' => $usuario->permisos_solicitados_at !== null,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener preferencias: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener preferencias'
            ], 500);
        }
    }

    /**
     * Actualizar una preferencia específica
     */
    public function update(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'preferencia' => 'required|string|in:mostrar_ubicacion,notificaciones_activas,mostrar_en_linea',
                'valor' => 'required|boolean'
            ]);

            $usuario = $this->retryOnDisconnect(function() use ($request) {
                return Usuario::find($request->usuario_id);
            });

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $usuario->{$request->preferencia} = $request->valor;
            $usuario->save();

            Log::info("Preferencia actualizada: {$request->preferencia} = " . ($request->valor ? 'true' : 'false') . " para usuario {$request->usuario_id}");

            return response()->json([
                'success' => true,
                'message' => 'Preferencia actualizada correctamente',
                'data' => [
                    $request->preferencia => $usuario->{$request->preferencia}
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al actualizar preferencia: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar preferencia'
            ], 500);
        }
    }

    /**
     * Actualizar estado de permisos del dispositivo
     */
    public function updatePermisos(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'permisos' => 'required|array'
            ]);

            $usuario = $this->retryOnDisconnect(function() use ($request) {
                return Usuario::find($request->usuario_id);
            });

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $permisosActualizados = [];

            if (isset($request->permisos['ubicacion'])) {
                $usuario->permiso_ubicacion_concedido = $request->permisos['ubicacion'];
                $permisosActualizados['ubicacion'] = $request->permisos['ubicacion'];
            }

            if (isset($request->permisos['notificaciones'])) {
                $usuario->permiso_notificaciones_concedido = $request->permisos['notificaciones'];
                $permisosActualizados['notificaciones'] = $request->permisos['notificaciones'];
            }

            if (isset($request->permisos['camara'])) {
                $usuario->permiso_camara_concedido = $request->permisos['camara'];
                $permisosActualizados['camara'] = $request->permisos['camara'];
            }

            if (isset($request->permisos['galeria'])) {
                $usuario->permiso_galeria_concedido = $request->permisos['galeria'];
                $permisosActualizados['galeria'] = $request->permisos['galeria'];
            }

            // Marcar que ya se solicitaron los permisos
            if (!$usuario->permisos_solicitados_at) {
                $usuario->permisos_solicitados_at = now();
            }

            $usuario->save();

            Log::info("Permisos actualizados para usuario {$request->usuario_id}: " . json_encode($permisosActualizados));

            return response()->json([
                'success' => true,
                'message' => 'Permisos actualizados correctamente',
                'data' => [
                    'permiso_ubicacion_concedido' => $usuario->permiso_ubicacion_concedido,
                    'permiso_notificaciones_concedido' => $usuario->permiso_notificaciones_concedido,
                    'permiso_camara_concedido' => $usuario->permiso_camara_concedido,
                    'permiso_galeria_concedido' => $usuario->permiso_galeria_concedido,
                    'permisos_solicitados' => true
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al actualizar permisos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar permisos'
            ], 500);
        }
    }

    /**
     * Verificar si ya se solicitaron los permisos al usuario
     */
    public function checkPermisosSolicitados(Request $request)
    {
        try {
            $usuario_id = $request->query('usuario_id');
            
            if (!$usuario_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID de usuario requerido'
                ], 400);
            }

            $usuario = $this->retryOnDisconnect(function() use ($usuario_id) {
                return Usuario::find($usuario_id);
            });

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'permisos_solicitados' => $usuario->permisos_solicitados_at !== null,
                    'fecha_solicitud' => $usuario->permisos_solicitados_at
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al verificar permisos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar permisos'
            ], 500);
        }
    }
}

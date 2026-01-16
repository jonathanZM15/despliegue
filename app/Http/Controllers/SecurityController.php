<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Models\HistorialContrasena;
use App\Models\SesionDispositivo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SecurityController extends Controller
{
    // Máximo de cambios de contraseña por día
    const MAX_PASSWORD_CHANGES_PER_DAY = 3;
    // Tiempo de bloqueo en minutos
    const PASSWORD_CHANGE_COOLDOWN_MINUTES = 60;
    // Tiempo de expiración del código 2FA en minutos
    const TWO_FACTOR_CODE_EXPIRY_MINUTES = 10;

    /**
     * Obtener estado de seguridad del usuario
     */
    public function getSecurityStatus(Request $request)
    {
        try {
            $usuario = Usuario::find($request->usuario_id);
            
            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Obtener último cambio de contraseña
            $ultimoCambio = HistorialContrasena::where('usuario_id', $usuario->id)
                ->orderBy('fecha_cambio', 'desc')
                ->first();

            // Contar dispositivos activos
            $dispositivosActivos = SesionDispositivo::where('usuario_id', $usuario->id)->count();

            // Verificar si puede cambiar contraseña
            $puedeCAmbiarPassword = $this->canChangePassword($usuario);

            return response()->json([
                'success' => true,
                'data' => [
                    'two_factor_enabled' => (bool) $usuario->two_factor_enabled,
                    'biometric_enabled' => (bool) $usuario->biometric_enabled,
                    'login_alerts_enabled' => (bool) $usuario->login_alerts_enabled,
                    'ultimo_cambio_password' => $ultimoCambio ? $ultimoCambio->fecha_cambio->toIso8601String() : null,
                    'dias_desde_cambio' => $ultimoCambio ? $ultimoCambio->fecha_cambio->diffInDays(now()) : null,
                    'dispositivos_activos' => $dispositivosActivos,
                    'puede_cambiar_password' => $puedeCAmbiarPassword['puede'],
                    'tiempo_restante_bloqueo' => $puedeCAmbiarPassword['tiempo_restante'] ?? null,
                    'intentos_cambio_hoy' => $this->getPasswordChangeAttemptsToday($usuario),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estado de seguridad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener historial de cambios de contraseña
     */
    public function getPasswordHistory(Request $request)
    {
        try {
            $usuario = Usuario::find($request->usuario_id);
            
            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $historial = HistorialContrasena::where('usuario_id', $usuario->id)
                ->orderBy('fecha_cambio', 'desc')
                ->take(10)
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'fecha' => $item->fecha_cambio->toIso8601String(),
                        'fecha_formateada' => $item->fecha_cambio->format('d/m/Y H:i'),
                        'ip_address' => $this->maskIpAddress($item->ip_address),
                        'dispositivo' => $this->parseUserAgent($item->user_agent),
                        'hace' => $item->fecha_cambio->diffForHumans(),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $historial
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener historial',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle autenticación de dos factores
     */
    public function toggleTwoFactor(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'enabled' => 'required|boolean',
            ]);

            $usuario = Usuario::find($request->usuario_id);

            if ($request->enabled) {
                // Activar 2FA - Enviar código de verificación primero
                $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                
                $usuario->two_factor_code = $codigo;
                $usuario->two_factor_expires_at = Carbon::now()->addMinutes(self::TWO_FACTOR_CODE_EXPIRY_MINUTES);
                $usuario->save();

                // Enviar código por correo
                $this->sendTwoFactorEmail($usuario, $codigo, 'activar');

                return response()->json([
                    'success' => true,
                    'requires_verification' => true,
                    'message' => 'Te hemos enviado un código de verificación a tu correo'
                ]);
            } else {
                // Desactivar 2FA
                $usuario->two_factor_enabled = false;
                $usuario->two_factor_code = null;
                $usuario->two_factor_expires_at = null;
                $usuario->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Autenticación de dos factores desactivada'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar 2FA',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verificar código 2FA para activación
     */
    public function verifyTwoFactorActivation(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'code' => 'required|string|size:6',
            ]);

            $usuario = Usuario::find($request->usuario_id);

            if (!$usuario->two_factor_code) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hay código pendiente de verificación'
                ], 400);
            }

            if (Carbon::now()->isAfter($usuario->two_factor_expires_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El código ha expirado. Solicita uno nuevo.'
                ], 400);
            }

            if ($usuario->two_factor_code !== $request->code) {
                return response()->json([
                    'success' => false,
                    'message' => 'Código incorrecto'
                ], 400);
            }

            // Activar 2FA
            $usuario->two_factor_enabled = true;
            $usuario->two_factor_code = null;
            $usuario->two_factor_expires_at = null;
            $usuario->save();

            return response()->json([
                'success' => true,
                'message' => 'Autenticación de dos factores activada correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar código',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Enviar código 2FA para login
     */
    public function sendTwoFactorCode(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
            ]);

            $usuario = Usuario::find($request->usuario_id);

            if (!$usuario->two_factor_enabled) {
                return response()->json([
                    'success' => false,
                    'message' => '2FA no está activado para este usuario'
                ], 400);
            }

            $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            
            $usuario->two_factor_code = $codigo;
            $usuario->two_factor_expires_at = Carbon::now()->addMinutes(self::TWO_FACTOR_CODE_EXPIRY_MINUTES);
            $usuario->save();

            // Enviar código por correo
            $this->sendTwoFactorEmail($usuario, $codigo, 'login');

            return response()->json([
                'success' => true,
                'message' => 'Código enviado a tu correo',
                'expires_in' => self::TWO_FACTOR_CODE_EXPIRY_MINUTES
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar código',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verificar código 2FA para login
     */
    public function verifyTwoFactorLogin(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'code' => 'required|string|size:6',
            ]);

            $usuario = Usuario::find($request->usuario_id);

            if (!$usuario->two_factor_code) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hay código pendiente'
                ], 400);
            }

            if (Carbon::now()->isAfter($usuario->two_factor_expires_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El código ha expirado'
                ], 400);
            }

            if ($usuario->two_factor_code !== $request->code) {
                return response()->json([
                    'success' => false,
                    'message' => 'Código incorrecto'
                ], 400);
            }

            // Limpiar código
            $usuario->two_factor_code = null;
            $usuario->two_factor_expires_at = null;
            $usuario->save();

            return response()->json([
                'success' => true,
                'message' => 'Código verificado correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar código',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle desbloqueo biométrico
     */
    public function toggleBiometric(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'enabled' => 'required|boolean',
            ]);

            $usuario = Usuario::find($request->usuario_id);
            $usuario->biometric_enabled = $request->enabled;
            $usuario->save();

            return response()->json([
                'success' => true,
                'message' => $request->enabled 
                    ? 'Desbloqueo biométrico activado' 
                    : 'Desbloqueo biométrico desactivado'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar configuración biométrica',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle alertas de login
     */
    public function toggleLoginAlerts(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'enabled' => 'required|boolean',
            ]);

            $usuario = Usuario::find($request->usuario_id);
            $usuario->login_alerts_enabled = $request->enabled;
            $usuario->save();

            return response()->json([
                'success' => true,
                'message' => $request->enabled 
                    ? 'Alertas de inicio de sesión activadas' 
                    : 'Alertas de inicio de sesión desactivadas'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar alertas',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener dispositivos conectados
     */
    public function getConnectedDevices(Request $request)
    {
        try {
            $usuario = Usuario::find($request->usuario_id);
            
            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $dispositivos = SesionDispositivo::where('usuario_id', $usuario->id)
                ->orderBy('ultimo_acceso', 'desc')
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'dispositivo' => $item->dispositivo ?? 'Dispositivo desconocido',
                        'plataforma' => $item->plataforma,
                        'modelo' => $item->modelo,
                        'ubicacion' => $item->ubicacion ?? 'Ubicación desconocida',
                        'ultimo_acceso' => $item->ultimo_acceso->toIso8601String(),
                        'ultimo_acceso_formateado' => $item->ultimo_acceso->diffForHumans(),
                        'es_actual' => (bool) $item->es_actual,
                        'ip_address' => $this->maskIpAddress($item->ip_address),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $dispositivos
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener dispositivos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cerrar sesión en un dispositivo específico
     */
    public function revokeDevice(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'device_id' => 'required|exists:sesiones_dispositivos,id',
            ]);

            $dispositivo = SesionDispositivo::where('id', $request->device_id)
                ->where('usuario_id', $request->usuario_id)
                ->first();

            if (!$dispositivo) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dispositivo no encontrado'
                ], 404);
            }

            if ($dispositivo->es_actual) {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes cerrar la sesión actual desde aquí'
                ], 400);
            }

            // Revocar token de Sanctum si existe
            $usuario = Usuario::find($request->usuario_id);
            $usuario->tokens()->where('id', $dispositivo->token_id)->delete();

            $dispositivo->delete();

            return response()->json([
                'success' => true,
                'message' => 'Sesión cerrada correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cerrar sesión',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cerrar todas las sesiones excepto la actual
     */
    public function revokeAllDevices(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'current_device_id' => 'nullable|integer',
            ]);

            $usuario = Usuario::find($request->usuario_id);

            // Obtener sesión actual
            $sesionActual = SesionDispositivo::where('usuario_id', $request->usuario_id)
                ->where('es_actual', true)
                ->first();

            // Eliminar todas las sesiones excepto la actual
            SesionDispositivo::where('usuario_id', $request->usuario_id)
                ->where('es_actual', false)
                ->delete();

            // Revocar todos los tokens excepto el actual
            if ($sesionActual) {
                $usuario->tokens()->where('id', '!=', $sesionActual->token_id)->delete();
            } else {
                // Si no hay sesión marcada como actual, eliminar todo
                $usuario->tokens()->delete();
                SesionDispositivo::where('usuario_id', $request->usuario_id)->delete();
            }

            return response()->json([
                'success' => true,
                'message' => 'Todas las otras sesiones han sido cerradas'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cerrar sesiones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Registrar cambio de contraseña en historial
     */
    public function registerPasswordChange(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
            ]);

            $usuario = Usuario::find($request->usuario_id);

            // Verificar si puede cambiar contraseña
            $puedeCAmbiar = $this->canChangePassword($usuario);
            if (!$puedeCAmbiar['puede']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debes esperar ' . $puedeCAmbiar['tiempo_restante'] . ' para cambiar tu contraseña nuevamente',
                    'tiempo_restante' => $puedeCAmbiar['tiempo_restante']
                ], 429);
            }

            // Registrar en historial
            HistorialContrasena::create([
                'usuario_id' => $usuario->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'fecha_cambio' => now(),
            ]);

            // Actualizar contador de intentos
            $usuario->ultimo_cambio_password = now();
            $usuario->intentos_cambio_password = $this->getPasswordChangeAttemptsToday($usuario) + 1;
            
            // Si alcanzó el límite, establecer bloqueo
            if ($usuario->intentos_cambio_password >= self::MAX_PASSWORD_CHANGES_PER_DAY) {
                $usuario->bloqueado_cambio_hasta = Carbon::now()->addMinutes(self::PASSWORD_CHANGE_COOLDOWN_MINUTES);
            }
            
            $usuario->save();

            // Enviar alerta si está activado
            if ($usuario->login_alerts_enabled) {
                $this->sendPasswordChangeAlert($usuario, $request->ip());
            }

            return response()->json([
                'success' => true,
                'message' => 'Cambio de contraseña registrado'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar cambio',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ============ MÉTODOS AUXILIARES ============

    /**
     * Verificar si el usuario puede cambiar su contraseña
     */
    private function canChangePassword($usuario)
    {
        // Verificar si hay bloqueo activo
        if ($usuario->bloqueado_cambio_hasta && Carbon::now()->isBefore($usuario->bloqueado_cambio_hasta)) {
            $minutos = Carbon::now()->diffInMinutes($usuario->bloqueado_cambio_hasta);
            return [
                'puede' => false,
                'tiempo_restante' => $minutos . ' minutos'
            ];
        }

        // Resetear contador si pasó un día
        if ($usuario->ultimo_cambio_password && 
            Carbon::parse($usuario->ultimo_cambio_password)->isYesterday()) {
            $usuario->intentos_cambio_password = 0;
            $usuario->bloqueado_cambio_hasta = null;
            $usuario->save();
        }

        return ['puede' => true];
    }

    /**
     * Obtener intentos de cambio de contraseña hoy
     */
    private function getPasswordChangeAttemptsToday($usuario)
    {
        return HistorialContrasena::where('usuario_id', $usuario->id)
            ->whereDate('fecha_cambio', today())
            ->count();
    }

    /**
     * Enmascarar dirección IP
     */
    private function maskIpAddress($ip)
    {
        if (!$ip) return 'Desconocida';
        
        $parts = explode('.', $ip);
        if (count($parts) === 4) {
            return $parts[0] . '.' . $parts[1] . '.***.' . $parts[3];
        }
        return $ip;
    }

    /**
     * Parsear User Agent
     */
    private function parseUserAgent($userAgent)
    {
        if (!$userAgent) return 'Dispositivo desconocido';

        if (stripos($userAgent, 'iPhone') !== false) {
            return 'iPhone';
        } elseif (stripos($userAgent, 'Android') !== false) {
            return 'Android';
        } elseif (stripos($userAgent, 'Windows') !== false) {
            return 'Windows';
        } elseif (stripos($userAgent, 'Mac') !== false) {
            return 'Mac';
        }

        return 'Dispositivo móvil';
    }

    /**
     * Enviar email de código 2FA
     */
    private function sendTwoFactorEmail($usuario, $codigo, $tipo)
    {
        $asunto = $tipo === 'activar' 
            ? 'Activa la autenticación de dos factores' 
            : 'Código de verificación para iniciar sesión';

        $mensaje = $tipo === 'activar'
            ? 'Usa este código para activar la autenticación de dos factores en tu cuenta.'
            : 'Usa este código para completar tu inicio de sesión.';

        try {
            Mail::send([], [], function ($mail) use ($usuario, $codigo, $asunto, $mensaje) {
                $mail->to($usuario->correo)
                    ->subject($asunto)
                    ->html("
                        <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;'>
                            <div style='text-align: center; margin-bottom: 30px;'>
                                <h1 style='color: #a729d4; margin: 0;'>🔐 Verificación de Seguridad</h1>
                            </div>
                            <p style='color: #333; font-size: 16px;'>Hola {$usuario->nombre},</p>
                            <p style='color: #666; font-size: 14px;'>{$mensaje}</p>
                            <div style='background: linear-gradient(135deg, #a729d4, #ff1c90); padding: 25px; border-radius: 15px; text-align: center; margin: 25px 0;'>
                                <p style='color: #fff; font-size: 14px; margin: 0 0 10px 0;'>Tu código de verificación es:</p>
                                <h1 style='color: #fff; font-size: 36px; letter-spacing: 8px; margin: 0;'>{$codigo}</h1>
                            </div>
                            <p style='color: #999; font-size: 12px; text-align: center;'>
                                Este código expira en " . self::TWO_FACTOR_CODE_EXPIRY_MINUTES . " minutos.<br>
                                Si no solicitaste este código, ignora este mensaje.
                            </p>
                        </div>
                    ");
            });
        } catch (\Exception $e) {
            \Log::error('Error enviando email 2FA: ' . $e->getMessage());
        }
    }

    /**
     * Enviar alerta de cambio de contraseña
     */
    private function sendPasswordChangeAlert($usuario, $ip)
    {
        try {
            Mail::send([], [], function ($mail) use ($usuario, $ip) {
                $fecha = now()->format('d/m/Y H:i');
                $mail->to($usuario->correo)
                    ->subject('🔔 Tu contraseña ha sido cambiada')
                    ->html("
                        <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;'>
                            <div style='text-align: center; margin-bottom: 30px;'>
                                <h1 style='color: #f59e0b; margin: 0;'>🔔 Alerta de Seguridad</h1>
                            </div>
                            <p style='color: #333; font-size: 16px;'>Hola {$usuario->nombre},</p>
                            <p style='color: #666; font-size: 14px;'>Tu contraseña ha sido cambiada exitosamente.</p>
                            <div style='background: #f8f8f8; padding: 20px; border-radius: 10px; margin: 20px 0;'>
                                <p style='margin: 5px 0; color: #666;'><strong>Fecha:</strong> {$fecha}</p>
                                <p style='margin: 5px 0; color: #666;'><strong>IP:</strong> {$ip}</p>
                            </div>
                            <p style='color: #ef4444; font-size: 14px;'>
                                Si no realizaste este cambio, contacta a soporte inmediatamente.
                            </p>
                        </div>
                    ");
            });
        } catch (\Exception $e) {
            \Log::error('Error enviando alerta de cambio de contraseña: ' . $e->getMessage());
        }
    }

    /**
     * Enviar alerta de nuevo inicio de sesión
     */
    public function sendLoginAlert($usuario, $deviceInfo, $ip)
    {
        if (!$usuario->login_alerts_enabled) {
            return;
        }

        try {
            Mail::send([], [], function ($mail) use ($usuario, $deviceInfo, $ip) {
                $fecha = now()->format('d/m/Y H:i');
                $mail->to($usuario->correo)
                    ->subject('🔔 Nuevo inicio de sesión detectado')
                    ->html("
                        <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;'>
                            <div style='text-align: center; margin-bottom: 30px;'>
                                <h1 style='color: #22c55e; margin: 0;'>🔔 Nuevo Inicio de Sesión</h1>
                            </div>
                            <p style='color: #333; font-size: 16px;'>Hola {$usuario->nombre},</p>
                            <p style='color: #666; font-size: 14px;'>Se ha detectado un nuevo inicio de sesión en tu cuenta.</p>
                            <div style='background: #f8f8f8; padding: 20px; border-radius: 10px; margin: 20px 0;'>
                                <p style='margin: 5px 0; color: #666;'><strong>Dispositivo:</strong> {$deviceInfo['dispositivo']}</p>
                                <p style='margin: 5px 0; color: #666;'><strong>Plataforma:</strong> {$deviceInfo['plataforma']}</p>
                                <p style='margin: 5px 0; color: #666;'><strong>Fecha:</strong> {$fecha}</p>
                                <p style='margin: 5px 0; color: #666;'><strong>IP:</strong> {$ip}</p>
                            </div>
                            <p style='color: #666; font-size: 14px;'>
                                Si fuiste tú, puedes ignorar este mensaje. Si no reconoces esta actividad, 
                                cambia tu contraseña inmediatamente.
                            </p>
                        </div>
                    ");
            });
        } catch (\Exception $e) {
            \Log::error('Error enviando alerta de login: ' . $e->getMessage());
        }
    }

    /**
     * Registrar dispositivo al iniciar sesión
     */
    public function registerDevice(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'token_id' => 'required|string',
                'dispositivo' => 'nullable|string',
                'plataforma' => 'nullable|string',
                'modelo' => 'nullable|string',
            ]);

            $usuario = Usuario::find($request->usuario_id);

            // Marcar todos los dispositivos como no actuales
            SesionDispositivo::where('usuario_id', $usuario->id)
                ->update(['es_actual' => false]);

            // Verificar si ya existe este dispositivo
            $dispositivo = SesionDispositivo::where('usuario_id', $usuario->id)
                ->where('token_id', $request->token_id)
                ->first();

            if ($dispositivo) {
                $dispositivo->update([
                    'ultimo_acceso' => now(),
                    'es_actual' => true,
                    'ip_address' => $request->ip(),
                ]);
            } else {
                $dispositivo = SesionDispositivo::create([
                    'usuario_id' => $usuario->id,
                    'token_id' => $request->token_id,
                    'dispositivo' => $request->dispositivo ?? 'Dispositivo móvil',
                    'plataforma' => $request->plataforma ?? 'Desconocida',
                    'modelo' => $request->modelo,
                    'ip_address' => $request->ip(),
                    'ultimo_acceso' => now(),
                    'es_actual' => true,
                ]);

                // Enviar alerta de nuevo dispositivo si está activado
                $this->sendLoginAlert($usuario, [
                    'dispositivo' => $dispositivo->dispositivo,
                    'plataforma' => $dispositivo->plataforma,
                ], $request->ip());
            }

            return response()->json([
                'success' => true,
                'device_id' => $dispositivo->id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar dispositivo',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

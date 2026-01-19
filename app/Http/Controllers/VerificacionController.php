<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Models\Usuario;
use Carbon\Carbon;

class VerificacionController extends Controller
{
    /**
     * Paso 1: El usuario ingresa su teléfono y se envía un código a su correo
     */
    public function enviarCodigo(Request $request)
    {
        $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'telefono' => 'required|string|min:10|max:20',
            'codigo_pais_iso' => 'nullable|string|size:3',
        ]);

        $usuario = Usuario::find($request->usuario_id);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Verificar si ya está verificado
        if ($usuario->cuenta_verificada) {
            return response()->json([
                'success' => false,
                'message' => 'Tu cuenta ya está verificada'
            ], 400);
        }

        // Generar código de 6 dígitos
        $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Guardar teléfono, código de país ISO y código de verificación (expira en 10 minutos)
        $usuario->telefono = $request->telefono;
        $usuario->codigo_pais_iso = $request->codigo_pais_iso;
        $usuario->codigo_verificacion = $codigo;
        $usuario->codigo_verificacion_expira = Carbon::now()->addMinutes(10);
        $usuario->save();

        // Enviar correo con el código
        try {
            \Log::info("Intentando enviar código de verificación a: {$usuario->correo}");
            
            Mail::send([], [], function ($message) use ($usuario, $codigo) {
                $message->to($usuario->correo)
                    ->subject('🔐 Código de Verificación - TAMATS')
                    ->html("
                        <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;'>
                            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 15px; text-align: center;'>
                                <h1 style='color: white; margin: 0;'>TAMATS</h1>
                                <p style='color: rgba(255,255,255,0.9); margin-top: 10px;'>Verificación de Cuenta</p>
                            </div>
                            <div style='padding: 30px; background: #f9f9f9; border-radius: 0 0 15px 15px;'>
                                <p style='color: #333; font-size: 16px;'>Hola <strong>{$usuario->nombre}</strong>,</p>
                                <p style='color: #666;'>Tu código de verificación es:</p>
                                <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; text-align: center; margin: 20px 0;'>
                                    <span style='font-size: 32px; font-weight: bold; color: white; letter-spacing: 8px;'>{$codigo}</span>
                                </div>
                                <p style='color: #888; font-size: 14px;'>Este código expira en 10 minutos.</p>
                                <p style='color: #888; font-size: 14px;'>Número de teléfono a verificar: <strong>{$usuario->telefono}</strong></p>
                                <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                                <p style='color: #aaa; font-size: 12px; text-align: center;'>Si no solicitaste este código, ignora este mensaje.</p>
                            </div>
                        </div>
                    ");
            });

            \Log::info("Código de verificación enviado exitosamente a: {$usuario->correo}");

            return response()->json([
                'success' => true,
                'message' => 'Código enviado a tu correo electrónico',
                'correo_parcial' => $this->ocultarCorreo($usuario->correo),
                'debug_codigo' => config('app.debug') ? $codigo : null,
            ]);

        } catch (\Exception $e) {
            \Log::error("Error enviando código de verificación a {$usuario->correo}: " . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar el correo. Intenta de nuevo.',
                'error' => config('app.debug') ? $e->getMessage() : null,
                'debug_codigo' => config('app.debug') ? $codigo : null,
            ], 500);
        }
    }

    /**
     * Paso 2: El usuario ingresa el código y se verifica la cuenta
     */
    public function verificarCodigo(Request $request)
    {
        $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'codigo' => 'required|string|size:6',
        ]);

        $usuario = Usuario::find($request->usuario_id);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Verificar si ya está verificado
        if ($usuario->cuenta_verificada) {
            return response()->json([
                'success' => false,
                'message' => 'Tu cuenta ya está verificada'
            ], 400);
        }

        // Verificar si tiene código pendiente
        if (!$usuario->codigo_verificacion || !$usuario->codigo_verificacion_expira) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes un código de verificación pendiente. Solicita uno nuevo.'
            ], 400);
        }

        // Verificar si el código expiró
        if (Carbon::now()->isAfter($usuario->codigo_verificacion_expira)) {
            $usuario->codigo_verificacion = null;
            $usuario->codigo_verificacion_expira = null;
            $usuario->save();

            return response()->json([
                'success' => false,
                'message' => 'El código ha expirado. Solicita uno nuevo.'
            ], 400);
        }

        // Verificar si el código es correcto
        if ($usuario->codigo_verificacion !== $request->codigo) {
            return response()->json([
                'success' => false,
                'message' => 'Código incorrecto. Verifica e intenta de nuevo.'
            ], 400);
        }

        // ¡Verificación exitosa!
        $usuario->cuenta_verificada = true;
        $usuario->codigo_verificacion = null;
        $usuario->codigo_verificacion_expira = null;
        $usuario->save();

        return response()->json([
            'success' => true,
            'message' => '¡Cuenta verificada exitosamente! 🎉',
            'cuenta_verificada' => true,
            'telefono' => $usuario->telefono
        ]);
    }

    /**
     * Obtener estado de verificación del usuario
     */
    public function estadoVerificacion(Request $request, $usuarioId)
    {
        $usuario = Usuario::find($usuarioId);

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'cuenta_verificada' => (bool) $usuario->cuenta_verificada,
            'telefono' => $usuario->telefono,
            'codigo_pais_iso' => $usuario->codigo_pais_iso,
            'tiene_codigo_pendiente' => !empty($usuario->codigo_verificacion) && 
                Carbon::now()->isBefore($usuario->codigo_verificacion_expira)
        ]);
    }

    /**
     * Reenviar código de verificación
     */
    public function reenviarCodigo(Request $request)
    {
        $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
        ]);

        $usuario = Usuario::find($request->usuario_id);

        if (!$usuario || !$usuario->telefono) {
            return response()->json([
                'success' => false,
                'message' => 'Primero debes ingresar tu número de teléfono'
            ], 400);
        }

        // Reutilizar el método enviarCodigo
        $request->merge(['telefono' => $usuario->telefono]);
        return $this->enviarCodigo($request);
    }

    /**
     * Ocultar parcialmente el correo para mostrar al usuario
     */
    private function ocultarCorreo($correo)
    {
        $partes = explode('@', $correo);
        $nombre = $partes[0];
        $dominio = $partes[1];
        
        $visible = substr($nombre, 0, 2);
        $oculto = str_repeat('*', max(strlen($nombre) - 2, 3));
        
        return $visible . $oculto . '@' . $dominio;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\PasswordReset;
use App\Traits\RetryDatabaseConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;

class PasswordResetController extends Controller
{
    use RetryDatabaseConnection;

    /**
     * Enviar código de recuperación al correo
     */
    public function sendCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'correo' => 'required|email',
        ], [
            'correo.required' => 'El correo es obligatorio',
            'correo.email' => 'El correo debe ser válido',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            return $this->retryOnConnectionError(function () use ($request) {
                // Verificar que el correo exista
                $usuario = Usuario::where('correo', $request->correo)->first();

                if (!$usuario) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No existe una cuenta con este correo electrónico'
                    ], 404);
                }

                // Invalidar códigos anteriores
                PasswordReset::where('correo', $request->correo)
                    ->where('usado', false)
                    ->update(['usado' => true]);

                // Generar código de 6 dígitos
                $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

                // Crear registro de recuperación (expira en 5 minutos)
                $passwordReset = PasswordReset::create([
                    'correo' => $request->correo,
                    'codigo' => $codigo,
                    'expires_at' => now()->addMinutes(5),
                ]);

                // Enviar correo con el código de forma síncrona
                $correoEnviado = false;
                $errorCorreo = null;
                
                try {
                    Mail::send('emails.password_reset', [
                        'nombre' => $usuario->nombre,
                        'codigo' => $codigo,
                    ], function ($message) use ($request) {
                        $message->to($request->correo)
                            ->subject('🔐 Código de recuperación - TAMATS');
                    });
                    $correoEnviado = true;
                    \Log::info("Correo de recuperación enviado a: {$request->correo}");
                } catch (\Exception $e) {
                    $errorCorreo = $e->getMessage();
                    \Log::error('Error enviando correo de recuperación: ' . $e->getMessage());
                    \Log::error('Stack trace: ' . $e->getTraceAsString());
                }

                // Si no se pudo enviar el correo, devolver error
                if (!$correoEnviado) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No se pudo enviar el correo. Intenta de nuevo.',
                        'debug_error' => config('app.debug') ? $errorCorreo : null,
                        'debug_codigo' => config('app.debug') ? $codigo : null,
                    ], 500);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Se ha enviado un código de verificación a tu correo',
                    'debug_codigo' => config('app.debug') ? $codigo : null,
                ], 200);
            });

        } catch (\Exception $e) {
            \Log::error('Error en sendCode: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión con el servidor. La base de datos puede estar inactiva. Intenta de nuevo en unos segundos.'
            ], 500);
        }
    }

    /**
     * Verificar código de recuperación
     */
    public function verifyCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'correo' => 'required|email',
            'codigo' => 'required|string|size:6',
        ], [
            'correo.required' => 'El correo es obligatorio',
            'codigo.required' => 'El código es obligatorio',
            'codigo.size' => 'El código debe tener 6 dígitos',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            return $this->retryOnConnectionError(function () use ($request) {
                // Buscar el código más reciente no usado
                $passwordReset = PasswordReset::where('correo', $request->correo)
                    ->where('codigo', $request->codigo)
                    ->where('usado', false)
                    ->latest()
                    ->first();

                if (!$passwordReset) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Código inválido o ya utilizado'
                    ], 400);
                }

                if ($passwordReset->isExpired()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El código ha expirado. Solicita uno nuevo.'
                    ], 400);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Código verificado correctamente',
                    'token' => base64_encode($request->correo . '|' . $request->codigo . '|' . now()->timestamp),
                ], 200);
            });

        } catch (\Exception $e) {
            \Log::error('Error en verifyCode: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión con el servidor. Intenta de nuevo en unos segundos.'
            ], 500);
        }
    }

    /**
     * Restablecer contraseña
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'correo' => 'required|email',
            'codigo' => 'required|string|size:6',
            'contrasena' => 'required|string|min:6|confirmed',
        ], [
            'correo.required' => 'El correo es obligatorio',
            'codigo.required' => 'El código es obligatorio',
            'contrasena.required' => 'La nueva contraseña es obligatoria',
            'contrasena.min' => 'La contraseña debe tener al menos 6 caracteres',
            'contrasena.confirmed' => 'Las contraseñas no coinciden',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            return $this->retryOnConnectionError(function () use ($request) {
                // Verificar que el código sea válido
                $passwordReset = PasswordReset::where('correo', $request->correo)
                    ->where('codigo', $request->codigo)
                    ->where('usado', false)
                    ->latest()
                    ->first();

                if (!$passwordReset || $passwordReset->isExpired()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Código inválido o expirado. Solicita uno nuevo.'
                    ], 400);
                }

                // Actualizar la contraseña del usuario
                $usuario = Usuario::where('correo', $request->correo)->first();

                if (!$usuario) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Usuario no encontrado'
                    ], 404);
                }

                $usuario->contrasena = Hash::make($request->contrasena);
                $usuario->save();

                // Marcar el código como usado
                $passwordReset->usado = true;
                $passwordReset->save();

                return response()->json([
                    'success' => true,
                    'message' => '¡Contraseña actualizada exitosamente!'
                ], 200);
            });

        } catch (\Exception $e) {
            \Log::error('Error en resetPassword: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión con el servidor. Intenta de nuevo en unos segundos.'
            ], 500);
        }
    }

    /**
     * Cambiar contraseña (usuario autenticado)
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required|integer',
            'contrasena_actual' => 'required|string',
            'contrasena_nueva' => 'required|string|min:6|confirmed',
        ], [
            'contrasena_actual.required' => 'La contraseña actual es obligatoria',
            'contrasena_nueva.required' => 'La nueva contraseña es obligatoria',
            'contrasena_nueva.min' => 'La nueva contraseña debe tener al menos 6 caracteres',
            'contrasena_nueva.confirmed' => 'Las contraseñas no coinciden',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            return $this->retryOnConnectionError(function () use ($request) {
                $usuario = Usuario::find($request->usuario_id);

                if (!$usuario) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Usuario no encontrado'
                    ], 404);
                }

                // Verificar contraseña actual
                if (!Hash::check($request->contrasena_actual, $usuario->contrasena)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La contraseña actual es incorrecta'
                    ], 401);
                }

                // Verificar que la nueva contraseña sea diferente
                if (Hash::check($request->contrasena_nueva, $usuario->contrasena)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La nueva contraseña debe ser diferente a la actual'
                    ], 400);
                }

                // Actualizar contraseña
                $usuario->contrasena = Hash::make($request->contrasena_nueva);
                $usuario->save();

                return response()->json([
                    'success' => true,
                    'message' => '¡Contraseña cambiada exitosamente!'
                ], 200);
            });

        } catch (\Exception $e) {
            \Log::error('Error en changePassword: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión con el servidor. Intenta de nuevo en unos segundos.'
            ], 500);
        }
    }
}

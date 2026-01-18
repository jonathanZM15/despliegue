<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PermisoController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\InteraccionController;
use App\Http\Controllers\ConversacionController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ComentarioController;
use App\Http\Controllers\FavoritoController;
use App\Http\Controllers\VerificacionController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\PreferenciasController;
use App\Http\Controllers\SoporteController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\AdminStatsController;
use App\Http\Controllers\AdminUsuariosController;

// ============================================================
// RUTAS PÚBLICAS (sin autenticación)
// ============================================================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

// -------- RECUPERACIÓN DE CONTRASEÑA --------
Route::post('/password/send-code', [PasswordResetController::class, 'sendCode']);
Route::post('/password/verify-code', [PasswordResetController::class, 'verifyCode']);
Route::post('/password/reset', [PasswordResetController::class, 'resetPassword']);

// ============================================================
// RUTAS PROTEGIDAS (requieren usuario_id)
// ============================================================
Route::middleware('user.session')->group(function () {
    
    // -------- PERFIL --------
    Route::get('/profile', [AuthController::class, 'getProfile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::patch('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/profile/photo', [AuthController::class, 'updateProfilePhoto']);
    
    // -------- ACTIVIDAD DEL USUARIO --------
    Route::get('/usuario/actividad', [AuthController::class, 'getActivityStats']);
    
    // -------- PUBLICACIONES --------
    Route::post('/publicaciones', [AuthController::class, 'uploadPublication']);
    Route::get('/publicaciones/feed', [AuthController::class, 'getPublicationsFeed']); // Feed de publicaciones
    Route::get('/publicaciones/{usuarioId}', [AuthController::class, 'getPublications']);
    Route::get('/publicaciones/{usuarioId}/stats', [AuthController::class, 'getPublicationStats']);
    Route::post('/publicaciones/{publicacionId}/like', [AuthController::class, 'togglePublicationLike']);

    // -------- COMENTARIOS --------
    Route::get('/publicaciones/{publicacionId}/comentarios', [ComentarioController::class, 'index']);
    Route::post('/publicaciones/{publicacionId}/comentarios', [ComentarioController::class, 'store']);
    Route::delete('/comentarios/{comentarioId}', [ComentarioController::class, 'destroy']);

    // -------- FAVORITOS --------
    Route::get('/favoritos', [FavoritoController::class, 'index']);
    Route::post('/publicaciones/{publicacionId}/favorito', [FavoritoController::class, 'toggle']);

    // -------- EXPLORAR --------
    Route::get('/explorar', [AuthController::class, 'getExploreProfiles']);

    // -------- USUARIOS (perfil público) --------
    Route::get('/usuarios/{usuarioId}', [AuthController::class, 'getUserById']);
    Route::get('/usuarios/{usuarioId}/intereses', [AuthController::class, 'getUserInteresesById']);
    
    // -------- INTERESES --------
    Route::get('/intereses', [AuthController::class, 'getIntereses']);
    Route::post('/intereses', [AuthController::class, 'saveIntereses']);
    
    // -------- PERMISOS --------
    Route::get('/mis-permisos', [PermisoController::class, 'misPermisos']);
    Route::get('/verificar-permiso/{codigo}', [PermisoController::class, 'verificarPermiso']);
    
    // -------- NOTIFICACIONES --------
    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::get('/notificaciones/no-leidas', [NotificacionController::class, 'noLeidas']);
    Route::post('/notificaciones/{id}/leer', [NotificacionController::class, 'marcarLeida']);
    Route::post('/notificaciones/leer-todas', [NotificacionController::class, 'marcarTodasLeidas']);
    Route::delete('/notificaciones/{id}', [NotificacionController::class, 'destroy']);
    Route::post('/notificaciones/fcm-token', [NotificacionController::class, 'actualizarFcmToken']);
    
    // -------- INTERACCIONES (LIKES/MATCHES) --------
    Route::post('/interacciones/like', [InteraccionController::class, 'like']);
    Route::post('/interacciones/dislike', [InteraccionController::class, 'dislike']);
    Route::get('/interacciones/mis-likes', [InteraccionController::class, 'misLikes']);
    Route::get('/interacciones/mis-matches', [InteraccionController::class, 'misMatches']);
    Route::get('/interacciones/notificaciones-publicaciones', [InteraccionController::class, 'notificacionesPublicaciones']);
    Route::delete('/interacciones/match/{usuarioId}', [InteraccionController::class, 'unmatch']);
    
    // -------- CONVERSACIONES (CHAT) --------
    Route::get('/conversaciones', [ConversacionController::class, 'index']);
    Route::get('/conversaciones/no-leidos', [ConversacionController::class, 'contarNoLeidos']);
    Route::get('/conversaciones/{id}', [ConversacionController::class, 'show']);
    Route::post('/conversaciones/{id}/mensaje', [ConversacionController::class, 'enviarMensaje']);
    Route::post('/conversaciones/{id}/bloquear', [ConversacionController::class, 'bloquear']);
    Route::post('/conversaciones/{id}/desbloquear', [ConversacionController::class, 'desbloquear']);

    // -------- MENSAJES (MEDIA) --------
    Route::get('/mensajes/{id}/foto', [MensajeController::class, 'foto']);
    
    // -------- SEGURIDAD (cambio de contraseña autenticado) --------
    Route::post('/password/change', [PasswordResetController::class, 'changePassword']);
    
    // -------- VERIFICACIÓN DE CUENTA --------
    Route::get('/verificacion/estado/{usuarioId}', [VerificacionController::class, 'estadoVerificacion']);
    Route::post('/verificacion/enviar-codigo', [VerificacionController::class, 'enviarCodigo']);
    Route::post('/verificacion/verificar-codigo', [VerificacionController::class, 'verificarCodigo']);
    Route::post('/verificacion/reenviar-codigo', [VerificacionController::class, 'reenviarCodigo']);
    
    // -------- SEGURIDAD AVANZADA --------
    Route::get('/seguridad/estado', [SecurityController::class, 'getSecurityStatus']);
    Route::get('/seguridad/historial-contrasenas', [SecurityController::class, 'getPasswordHistory']);
    Route::post('/seguridad/toggle-2fa', [SecurityController::class, 'toggleTwoFactor']);
    Route::post('/seguridad/verificar-2fa-activacion', [SecurityController::class, 'verifyTwoFactorActivation']);
    Route::post('/seguridad/enviar-codigo-2fa', [SecurityController::class, 'sendTwoFactorCode']);
    Route::post('/seguridad/verificar-2fa-login', [SecurityController::class, 'verifyTwoFactorLogin']);
    Route::post('/seguridad/toggle-biometrico', [SecurityController::class, 'toggleBiometric']);
    Route::post('/seguridad/toggle-alertas', [SecurityController::class, 'toggleLoginAlerts']);
    Route::get('/seguridad/dispositivos', [SecurityController::class, 'getConnectedDevices']);
    Route::post('/seguridad/revocar-dispositivo', [SecurityController::class, 'revokeDevice']);
    Route::post('/seguridad/revocar-todos-dispositivos', [SecurityController::class, 'revokeAllDevices']);
    Route::post('/seguridad/registrar-cambio-password', [SecurityController::class, 'registerPasswordChange']);
    Route::post('/seguridad/registrar-dispositivo', [SecurityController::class, 'registerDevice']);
    
    // -------- PREFERENCIAS DE USUARIO --------
    Route::get('/preferencias', [PreferenciasController::class, 'index']);
    Route::post('/preferencias/actualizar', [PreferenciasController::class, 'update']);
    Route::post('/preferencias/permisos', [PreferenciasController::class, 'updatePermisos']);
    Route::get('/preferencias/permisos-solicitados', [PreferenciasController::class, 'checkPermisosSolicitados']);
    
    // -------- SOPORTE (Staff) --------
    Route::get('/soporte/config', [SoporteController::class, 'getConfig']);
    Route::post('/soporte/estado', [SoporteController::class, 'updateEstado']);
    Route::post('/soporte/config', [SoporteController::class, 'updateConfig']);
    Route::get('/soporte/estadisticas', [SoporteController::class, 'getEstadisticas']);
    Route::get('/soporte/agentes', [SoporteController::class, 'getAgentesActivos']);
    
    // -------- SOPORTE (Usuarios - Consultas y Reportes) --------
    Route::post('/support/consulta', [SupportController::class, 'enviarConsulta']);
    Route::post('/support/problema', [SupportController::class, 'reportarProblema']);
    Route::get('/support/mis-tickets', [SupportController::class, 'getMisTickets']);
    Route::get('/support/ticket/{ticketId}', [SupportController::class, 'getTicket']);
    
    // -------- ADMIN (solo administradores) --------
    Route::prefix('admin')->group(function () {
        Route::middleware('admin')->get('/stats', [AdminStatsController::class, 'stats']);
        Route::middleware('admin')->get('/usuarios', [AdminUsuariosController::class, 'index']);
        Route::middleware('admin')->post('/usuarios', [AdminUsuariosController::class, 'store']);
        Route::middleware('admin')->put('/usuarios/{id}/estado', [AdminUsuariosController::class, 'actualizarEstado']);
        Route::get('/permisos', [PermisoController::class, 'index']);
        Route::get('/usuarios/{id}/permisos', [PermisoController::class, 'permisosDeUsuario']);
        Route::put('/usuarios/{id}/permisos/{permisoId}', [PermisoController::class, 'actualizarPermiso']);
        Route::put('/usuarios/{id}/permisos', [PermisoController::class, 'actualizarPermisos']);
    });
});

// Ruta de Sanctum (si la usas más adelante)
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

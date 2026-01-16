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
    
    // -------- ADMIN (solo administradores) --------
    Route::prefix('admin')->group(function () {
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

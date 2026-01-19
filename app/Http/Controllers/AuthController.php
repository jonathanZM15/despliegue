<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\UsuarioInteres;
use App\Models\FotoUsuario;
use App\Models\PublicacionLike;
use App\Models\Favorito;
use App\Services\NotificacionService;
use App\Services\PermisoService;
use App\Traits\RetryDatabaseConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class AuthController extends Controller
{
    use RetryDatabaseConnection;
    /**
     * Helper para generar URL completa de la foto
     * Usa la IP del request para que funcione desde dispositivos móviles
     */
    private function getFotoUrl($fotoPath)
    {
        return $this->storageUrl($fotoPath);
    }

    /**
     * Registrar un nuevo usuario
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:100',
            'correo' => 'required|email|unique:usuarios,correo|max:150',
            'contrasena' => 'required|string|min:6|confirmed',
            'fecha_nacimiento' => 'required|date|before:-18 years',
            'genero' => 'required|in:hombre,mujer,otro',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'correo.required' => 'El correo es obligatorio',
            'correo.email' => 'El correo debe ser válido',
            'correo.unique' => 'Este correo ya está registrado',
            'contrasena.required' => 'La contraseña es obligatoria',
            'contrasena.min' => 'La contraseña debe tener al menos 6 caracteres',
            'contrasena.confirmed' => 'Las contraseñas no coinciden',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria',
            'fecha_nacimiento.before' => 'Debes ser mayor de 18 años',
            'genero.required' => 'El género es obligatorio',
            'genero.in' => 'El género debe ser hombre, mujer u otro',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $usuario = Usuario::create([
                'nombre' => $request->nombre,
                'correo' => $request->correo,
                'contrasena' => Hash::make($request->contrasena),
                'fecha_nacimiento' => $request->fecha_nacimiento,
                'genero' => $request->genero,
                'biografia' => $request->biografia ?? null,
                'esta_activo' => true,
            ]);

            // Asignar rol 'usuario' por defecto y sus permisos
            $permisoService = app(PermisoService::class);
            $permisoService->asignarRolConPermisos($usuario, 'usuario');

            // Enviar correo de bienvenida
            try {
                Mail::send('emails.welcome', [
                    'nombre' => $usuario->nombre,
                    'correo' => $usuario->correo,
                ], function ($message) use ($usuario) {
                    $message->to($usuario->correo)
                        ->subject('🎉 ¡Bienvenido/a a TAMATS! Tu aventura comienza ahora 💕');
                });
            } catch (\Exception $e) {
                // No bloquear el registro si falla el envío del correo
                \Log::error('Error enviando correo de bienvenida: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Usuario registrado exitosamente',
                'data' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'correo' => $usuario->correo,
                    'genero' => $usuario->genero,
                    'fecha_nacimiento' => $usuario->fecha_nacimiento,
                    'foto' => $this->getFotoUrl($usuario->foto),
                    'edad' => \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age,
                    'rol' => 'usuario',
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar usuario',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Iniciar sesión
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'correo' => 'required|email',
            'contrasena' => 'required|string',
        ], [
            'correo.required' => 'El correo es obligatorio',
            'correo.email' => 'El correo debe ser válido',
            'contrasena.required' => 'La contraseña es obligatoria',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        $usuario = Usuario::where('correo', $request->correo)->first();

        if (!$usuario || !Hash::check($request->contrasena, $usuario->contrasena)) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales incorrectas'
            ], 401);
        }

        if (!$usuario->esta_activo) {
            // Suspensión temporal: si ya venció, reactivar y permitir login.
            if ($usuario->suspendido_hasta && Carbon::now()->greaterThanOrEqualTo($usuario->suspendido_hasta)) {
                $usuario->esta_activo = true;
                $usuario->suspendido_hasta = null;
                $usuario->save();
            } else {
                $message = 'Tu cuenta está desactivada';
                if ($usuario->suspendido_hasta) {
                    $message = 'Tu cuenta está suspendida hasta ' . Carbon::parse($usuario->suspendido_hasta)->toDateTimeString();
                }

                return response()->json([
                    'success' => false,
                    'message' => $message
                ], 403);
            }
        }

        // Obtener el rol del usuario (si no tiene, asignar 'usuario' por defecto)
        $rol = $usuario->roles()->first();
        if (!$rol) {
            // Si no tiene rol, asignarle el rol 'usuario' por defecto con permisos
            $permisoService = app(PermisoService::class);
            $permisoService->asignarRolConPermisos($usuario, 'usuario');
            $rol = $usuario->roles()->first();
        }

        // Obtener menús y permisos del usuario
        $permisoService = app(PermisoService::class);
        $permisosData = $permisoService->obtenerMenusYPermisos($usuario);

        // Marcar usuario como en línea (presencia simple)
        try {
            $usuario->en_linea = true;
            $usuario->save();
        } catch (\Exception $e) {
            // No bloquear login si falla el update de presencia
        }

        return response()->json([
            'success' => true,
            'message' => 'Inicio de sesión exitoso',
            'data' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'genero' => $usuario->genero,
                'fecha_nacimiento' => $usuario->fecha_nacimiento,
                'biografia' => $usuario->biografia,
                'foto' => $this->getFotoUrl($usuario->foto),
                'edad' => \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age,
                'rol' => $rol ? $rol->nombre : 'usuario',
                'menus' => $permisosData['menus'],
                'permisos' => $permisosData['permisos'],
            ]
        ], 200);
    }

    /**
     * Obtener datos del usuario actual
     */
    public function getProfile(Request $request)
    {
        $usuarioId = $request->usuario_id;

        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'correo' => $usuario->correo,
                    'edad' => \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age,
                    'fecha_nacimiento' => $usuario->fecha_nacimiento,
                    'genero' => $usuario->genero,
                    'biografia' => $usuario->biografia,
                    'latitud' => $usuario->latitud,
                    'longitud' => $usuario->longitud,
                    'ciudad' => $usuario->ciudad ?? 'No especificada',
                    'foto' => $this->getFotoUrl($usuario->foto),
                    'fotos_count' => $usuario->fotos()->count(),
                    'telefono' => $usuario->telefono,
                    'cuenta_verificada' => (bool) $usuario->cuenta_verificada,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener perfil',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar perfil del usuario
     */
    public function updateProfile(Request $request)
    {
        $usuarioId = $request->usuario_id;

        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes|string|max:100|unique:usuarios,nombre,' . $usuarioId,
            'genero' => 'sometimes|in:hombre,mujer,otro',
            'biografia' => 'sometimes|string|max:500',
            'latitud' => 'sometimes|numeric|between:-90,90',
            'longitud' => 'sometimes|numeric|between:-180,180',
            'ciudad' => 'sometimes|string|max:100',
        ], [
            'nombre.max' => 'El nombre no puede exceder 100 caracteres',
            'nombre.unique' => 'Este nombre de usuario ya está en uso',
            'biografia.max' => 'La biografía no puede exceder 500 caracteres',
            'ciudad.max' => 'La ciudad no puede exceder 100 caracteres',
            'latitud.between' => 'Latitud inválida',
            'longitud.between' => 'Longitud inválida',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Actualizar solo los campos proporcionados
            $usuario->update($request->only([
                'nombre',
                'genero',
                'biografia',
                'latitud',
                'longitud',
                'ciudad'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Perfil actualizado exitosamente',
                'data' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'correo' => $usuario->correo,
                    'edad' => \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age,
                    'genero' => $usuario->genero,
                    'biografia' => $usuario->biografia,
                    'latitud' => $usuario->latitud,
                    'longitud' => $usuario->longitud,
                    'ciudad' => $usuario->ciudad,
                    'foto' => $this->getFotoUrl($usuario->foto),
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar perfil',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cerrar sesión (opcional para futuro uso con tokens)
     */
    public function logout(Request $request)
    {
        // Presencia simple: si llega usuario_id, marcar como fuera de línea
        $usuarioId = $request->input('usuario_id');
        if ($usuarioId) {
            try {
                $usuario = Usuario::find($usuarioId);
                if ($usuario) {
                    $usuario->en_linea = false;
                    $usuario->save();
                }
            } catch (\Exception $e) {
                // No bloquear logout
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada exitosamente'
        ], 200);
    }

    /**
     * Explorar perfiles reales
     * - Excluye al usuario logeado
     * - Excluye roles administrador/soporte
     * - Devuelve foto de perfil, nombre, edad, ciudad y estatus en_linea
     */
    public function getExploreProfiles(Request $request)
    {
        $viewerId = $request->usuario_id;

        try {
            $perfiles = Usuario::query()
                ->where('id', '!=', $viewerId)
                ->whereDoesntHave('roles', function ($q) {
                    $q->whereIn('nombre', ['administrador', 'soporte']);
                })
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($u) {
                    return [
                        'id' => $u->id,
                        'nombre' => $u->nombre,
                        'edad' => \Carbon\Carbon::parse($u->fecha_nacimiento)->age,
                        'ciudad' => $u->ciudad ?? 'No especificada',
                        'foto_url' => $this->getFotoUrl($u->foto),
                        'en_linea' => (bool) ($u->en_linea ?? false),
                        'estado_conexion' => $u->getEstadoConexion(), // 'online', 'away', 'offline'
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $perfiles,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener perfiles',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener perfil de un usuario por ID (solo lectura)
     * - Excluye roles administrador/soporte
     */
    public function getUserById(Request $request, $usuarioId)
    {
        try {
            $usuario = Usuario::where('id', $usuarioId)
                ->whereDoesntHave('roles', function ($q) {
                    $q->whereIn('nombre', ['administrador', 'soporte']);
                })
                ->first();

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $usuario->id,
                    'nombre' => $usuario->nombre,
                    'edad' => \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age,
                    'fecha_nacimiento' => $usuario->fecha_nacimiento,
                    'genero' => $usuario->genero,
                    'biografia' => $usuario->biografia,
                    'ciudad' => $usuario->ciudad ?? 'No especificada',
                    'foto_url' => $this->getFotoUrl($usuario->foto),
                    'en_linea' => (bool) ($usuario->en_linea ?? false),
                    'cuenta_verificada' => (bool) $usuario->cuenta_verificada,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener intereses de un usuario por ID (solo lectura)
     * - Excluye roles administrador/soporte
     */
    public function getUserInteresesById(Request $request, $usuarioId)
    {
        try {
            $usuario = Usuario::where('id', $usuarioId)
                ->whereDoesntHave('roles', function ($q) {
                    $q->whereIn('nombre', ['administrador', 'soporte']);
                })
                ->first();

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $intereses = $usuario->intereses()->pluck('interes')->toArray();

            return response()->json([
                'success' => true,
                'data' => $intereses,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener intereses del usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener intereses del usuario
     */
    public function getIntereses(Request $request)
    {
        $usuarioId = $request->usuario_id;

        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $intereses = $usuario->intereses()->pluck('interes')->toArray();

            return response()->json([
                'success' => true,
                'data' => $intereses
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener intereses',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Guardar o actualizar intereses del usuario
     */
    public function saveIntereses(Request $request)
    {
        $usuarioId = $request->usuario_id;
        $intereses = $request->input('intereses', []);

        $validator = Validator::make($request->all(), [
            'intereses' => 'array|max:10',
            'intereses.*' => 'string|max:50'
        ], [
            'intereses.max' => 'No puedes seleccionar más de 10 intereses',
            'intereses.*.max' => 'El interés no puede exceder 50 caracteres'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Eliminar intereses anteriores
            $usuario->intereses()->delete();

            // Agregar nuevos intereses
            foreach ($intereses as $interes) {
                UsuarioInteres::create([
                    'usuario_id' => $usuarioId,
                    'interes' => $interes
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Intereses guardados exitosamente',
                'data' => $intereses
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar intereses',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar foto de perfil del usuario
     */
    public function updateProfilePhoto(Request $request)
    {
        $usuarioId = $request->usuario_id;

        // Validar que se envió una foto
        $validator = Validator::make($request->all(), [
            'foto' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120' // Máximo 5MB
        ], [
            'foto.required' => 'Debes seleccionar una foto',
            'foto.image' => 'El archivo debe ser una imagen',
            'foto.mimes' => 'La foto debe ser formato: jpeg, png, jpg o gif',
            'foto.max' => 'La foto no puede exceder 5MB'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Subir la nueva foto a Cloudinary
            $foto = $request->file('foto');
            $cloudinaryUpload = \CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary::upload($foto->getRealPath(), [
                'folder' => 'tamats/perfiles',
                'public_id' => 'perfil_' . $usuarioId . '_' . time(),
                'overwrite' => true,
                'resource_type' => 'image',
            ]);
            $secureUrl = $cloudinaryUpload->getSecurePath();

            // Eliminar foto anterior de Cloudinary si existe y es una URL de Cloudinary
            if ($usuario->foto && str_contains($usuario->foto, 'res.cloudinary.com')) {
                try {
                    $publicId = null;
                    $matches = [];
                    if (preg_match('#/tamats/perfiles/([^./]+)#', $usuario->foto, $matches)) {
                        $publicId = 'tamats/perfiles/' . $matches[1];
                    }
                    if ($publicId) {
                        \CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary::destroy($publicId);
                    }
                } catch (\Exception $ex) {}
            }

            // Guardar la URL de Cloudinary en la base de datos
            $usuario->foto = $secureUrl;
            $usuario->save();

            return response()->json([
                'success' => true,
                'message' => 'Foto de perfil actualizada exitosamente',
                'data' => [
                    'foto_url' => $secureUrl,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la foto de perfil',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Subir una nueva publicación (foto con descripción opcional)
     */
    public function uploadPublication(Request $request)
    {
        $usuarioId = $request->usuario_id;

        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required|exists:usuarios,id',
            'foto' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
            'descripcion' => 'nullable|string|max:500'
        ], [
            'usuario_id.required' => 'usuario_id es obligatorio',
            'usuario_id.exists' => 'Usuario no encontrado',
            'foto.required' => 'Debes seleccionar una foto',
            'foto.image' => 'El archivo debe ser una imagen',
            'foto.mimes' => 'La foto debe ser formato: jpeg, png, jpg o gif',
            'foto.max' => 'La foto no puede exceder 5MB',
            'descripcion.max' => 'La descripción no puede exceder 500 caracteres'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Subir la foto a Cloudinary
            $foto = $request->file('foto');
            $cloudinaryUpload = \CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary::upload($foto->getRealPath(), [
                'folder' => 'tamats/publicaciones',
                'public_id' => 'pub_' . $usuarioId . '_' . time(),
                'overwrite' => true,
                'resource_type' => 'image',
            ]);
            $secureUrl = $cloudinaryUpload->getSecurePath();

            // Obtener el último orden
            $ultimoOrden = FotoUsuario::where('usuario_id', $usuarioId)->max('orden') ?? 0;

            // Crear registro en fotos_usuarios
            $fotoUsuario = FotoUsuario::create([
                'usuario_id' => $usuarioId,
                'ruta_foto' => $secureUrl,
                'es_principal' => false,
                'orden' => $ultimoOrden + 1,
                'descripcion' => $request->descripcion ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Publicación subida exitosamente',
                'data' => [
                    'id' => $fotoUsuario->id,
                    'foto_url' => $secureUrl,
                    'foto_path' => $secureUrl,
                    'descripcion' => $fotoUsuario->descripcion,
                    'created_at' => $fotoUsuario->created_at
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al subir la publicación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener feed de publicaciones de todos los usuarios (excepto el actual)
     * Ordenado por fecha de creación (más recientes primero)
     */
    public function getPublicationsFeed(Request $request)
    {
        try {
            $viewerId = $request->query('viewer_id');
            $page = $request->query('page', 1);
            $perPage = $request->query('per_page', 20);

            // Obtener publicaciones con eager loading optimizado
            $query = FotoUsuario::with(['usuario:id,nombre,fecha_nacimiento,ciudad,foto'])
                ->withCount(['likes', 'comentarios'])
                ->orderBy('created_at', 'desc');

            if ($viewerId) {
                $query->where('usuario_id', '!=', $viewerId);
            }

            $publicaciones = $query->paginate($perPage, ['*'], 'page', $page);

            // Obtener IDs de usuarios para buscar fotos principales en una sola consulta
            $usuarioIds = $publicaciones->pluck('usuario_id')->unique()->toArray();
            
            // Obtener fotos principales de todos los usuarios en una sola consulta
            $fotosPrincipales = FotoUsuario::whereIn('usuario_id', $usuarioIds)
                ->where('es_principal', true)
                ->pluck('ruta_foto', 'usuario_id')
                ->toArray();

            // Si hay viewerId, obtener likes y favoritos en lote
            $likedByMeIds = [];
            $favoritosIds = [];
            if ($viewerId) {
                $publicacionIds = $publicaciones->pluck('id')->toArray();
                
                $likedByMeIds = PublicacionLike::where('usuario_id', $viewerId)
                    ->whereIn('foto_usuario_id', $publicacionIds)
                    ->pluck('foto_usuario_id')
                    ->toArray();
                
                $favoritosIds = Favorito::where('usuario_id', $viewerId)
                    ->whereIn('foto_usuario_id', $publicacionIds)
                    ->pluck('foto_usuario_id')
                    ->toArray();
            }

            $data = $publicaciones->map(function ($foto) use ($viewerId, $fotosPrincipales, $likedByMeIds, $favoritosIds) {
                $usuario = $foto->usuario;
                $fotoPrincipal = $fotosPrincipales[$foto->usuario_id] ?? null;

                return [
                    'id' => $foto->id,
                    'foto_url' => $this->getFotoUrl($foto->ruta_foto),
                    'descripcion' => $foto->descripcion,
                    'es_principal' => $foto->es_principal,
                    'likes_count' => (int) ($foto->likes_count ?? 0),
                    'liked_by_me' => in_array($foto->id, $likedByMeIds),
                    'comentarios_count' => (int) ($foto->comentarios_count ?? 0),
                    'es_favorito' => in_array($foto->id, $favoritosIds),
                    'created_at' => $foto->created_at,
                    'usuario' => [
                        'id' => $usuario->id,
                        'nombre' => $usuario->nombre,
                        'foto_principal' => $fotoPrincipal ? $this->getFotoUrl($fotoPrincipal) : null,
                        'edad' => $usuario->fecha_nacimiento 
                            ? \Carbon\Carbon::parse($usuario->fecha_nacimiento)->age 
                            : null,
                        'ciudad' => $usuario->ciudad,
                    ]
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'current_page' => $publicaciones->currentPage(),
                    'last_page' => $publicaciones->lastPage(),
                    'per_page' => $publicaciones->perPage(),
                    'total' => $publicaciones->total(),
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener feed de publicaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener publicaciones de un usuario
     */
    public function getPublications(Request $request, $usuarioId)
    {
        try {
            $usuario = Usuario::find($usuarioId);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $viewerId = $request->query('viewer_id');

            $publicaciones = FotoUsuario::where('usuario_id', $usuarioId)
                ->withCount(['likes', 'comentarios'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($foto) use ($viewerId) {
                    $likedByMe = false;
                    $savedByMe = false;
                    if ($viewerId) {
                        $likedByMe = $foto->likes()->where('usuario_id', $viewerId)->exists();
                        $savedByMe = \App\Models\Favorito::where('foto_usuario_id', $foto->id)
                            ->where('usuario_id', $viewerId)
                            ->exists();
                    }

                    return [
                        'id' => $foto->id,
                        'foto_url' => $this->getFotoUrl($foto->ruta_foto),
                        'descripcion' => $foto->descripcion,
                        'es_principal' => $foto->es_principal,
                        'likes_count' => (int) ($foto->likes_count ?? 0),
                        'comentarios_count' => (int) ($foto->comentarios_count ?? 0),
                        'liked_by_me' => (bool) $likedByMe,
                        'saved_by_me' => (bool) $savedByMe,
                        'created_at' => $foto->created_at
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $publicaciones
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener publicaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Stats de publicaciones calculadas en PostgreSQL
     * - publicaciones_count: COUNT(*) en fotos_usuarios
     * - likes_total: COUNT(*) en publicacion_likes (join por fotos_usuarios)
     */
    public function getPublicationStats(Request $request, $usuarioId)
    {
        try {
            $usuario = Usuario::find($usuarioId);
            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $publicacionesCount = FotoUsuario::where('usuario_id', $usuarioId)->count();

            $likesTotal = PublicacionLike::join('fotos_usuarios', 'publicacion_likes.foto_usuario_id', '=', 'fotos_usuarios.id')
                ->where('fotos_usuarios.usuario_id', $usuarioId)
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'usuario_id' => (int) $usuarioId,
                    'publicaciones_count' => (int) $publicacionesCount,
                    'likes_total' => (int) $likesTotal,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener stats de publicaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Dar/Quitar like a una publicación
     */
    public function togglePublicationLike(Request $request, $publicacionId)
    {
        $usuarioId = $request->usuario_id;

        $validator = Validator::make($request->all(), [
            'usuario_id' => 'required|exists:usuarios,id',
        ], [
            'usuario_id.required' => 'usuario_id es obligatorio',
            'usuario_id.exists' => 'Usuario no encontrado',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $publicacion = FotoUsuario::find($publicacionId);

            if (!$publicacion) {
                return response()->json([
                    'success' => false,
                    'message' => 'Publicación no encontrada'
                ], 404);
            }

            $existing = PublicacionLike::where('foto_usuario_id', $publicacionId)
                ->where('usuario_id', $usuarioId)
                ->first();

            $liked = false;
            if ($existing) {
                $existing->delete();
                $liked = false;
            } else {
                PublicacionLike::create([
                    'foto_usuario_id' => $publicacionId,
                    'usuario_id' => $usuarioId,
                ]);
                $liked = true;

                // Notificar al dueño de la publicación (si no es auto-like)
                try {
                    if ((int) $publicacion->usuario_id !== (int) $usuarioId) {
                        $origen = Usuario::find($usuarioId);
                        $destino = Usuario::find($publicacion->usuario_id);
                        if ($origen && $destino) {
                            app(NotificacionService::class)->notificarLikePublicacion($origen, $destino, (int) $publicacionId);
                        }
                    }
                } catch (\Exception $e) {
                    // No bloquear el flujo por fallos de notificación
                }
            }

            $likesCount = PublicacionLike::where('foto_usuario_id', $publicacionId)->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'publicacion_id' => (int) $publicacionId,
                    'liked' => (bool) $liked,
                    'likes_count' => (int) $likesCount,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar like',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de actividad del usuario para el Home
     * GET /api/usuario/actividad
     */
    public function getActivityStats(Request $request)
    {
        $usuarioId = $request->usuario_id;

        try {
            $usuario = Usuario::find($usuarioId);
            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Contar visitas al perfil (likes recibidos en interacciones, no en publicaciones)
            $visitasCount = \App\Models\Interaccion::where('usuario_destino_id', $usuarioId)
                ->where('tipo', 'like')
                ->count();

            // Contar matches activos
            $matchesCount = \App\Models\Interaccion::where(function ($query) use ($usuarioId) {
                $query->where('usuario_origen_id', $usuarioId)
                    ->orWhere('usuario_destino_id', $usuarioId);
            })
                ->where('es_match', true)
                ->count();
            
            // Evitar contar doble (cada match aparece 2 veces)
            $matchesCount = (int) ceil($matchesCount / 2);

            // Contar chats activos (conversaciones con al menos un mensaje)
            $chatsCount = \App\Models\Conversacion::where(function ($query) use ($usuarioId) {
                $query->where('usuario1_id', $usuarioId)
                    ->orWhere('usuario2_id', $usuarioId);
            })
                ->where('activa', true)
                ->whereHas('mensajes')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'visitas' => (int) $visitasCount,
                    'matches' => (int) $matchesCount,
                    'chats' => (int) $chatsCount,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas de actividad',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

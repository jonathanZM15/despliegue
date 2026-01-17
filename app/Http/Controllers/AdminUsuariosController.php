<?php

namespace App\Http\Controllers;

use App\Models\SesionDispositivo;
use App\Models\Usuario;
use App\Services\PermisoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUsuariosController extends Controller
{
    /**
     * POST /api/admin/usuarios
     * Crea un usuario de staff (administrador o soporte).
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'nombre' => 'required|string|max:100',
            'correo' => 'required|email|max:150|unique:usuarios,correo',
            'contrasena' => 'required|string|min:6',
            'fecha_nacimiento' => 'required|date|before:-18 years',
            'genero' => 'required|in:hombre,mujer,otro',
            'rol' => 'required|in:administrador,soporte',
        ]);

        $rol = (string) $request->input('rol');

        DB::beginTransaction();
        try {
            $usuario = Usuario::create([
                'nombre' => (string) $request->input('nombre'),
                'correo' => (string) $request->input('correo'),
                'contrasena' => Hash::make((string) $request->input('contrasena')),
                'fecha_nacimiento' => (string) $request->input('fecha_nacimiento'),
                'genero' => (string) $request->input('genero'),
                'biografia' => null,
                'esta_activo' => true,
            ]);

            $permisoService = app(PermisoService::class);
            $permisoService->asignarRolConPermisos($usuario, $rol);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'No se pudo crear el usuario',
                'error' => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado correctamente',
            'data' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'rol' => $rol,
                'genero' => $usuario->genero,
                'fecha_nacimiento' => $usuario->fecha_nacimiento,
                'esta_activo' => (bool) $usuario->esta_activo,
                'created_at' => optional($usuario->created_at)->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * GET /api/admin/usuarios
     * Query: search (opcional)
     * Devuelve usuarios ordenados del más nuevo al más antiguo.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'search' => 'nullable|string|max:150',
        ]);

        $search = trim((string) $request->query('search', ''));

        $baseQuery = Usuario::query()
            ->with(['roles:id,nombre'])
            ->orderByDesc('created_at');

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('correo', 'like', '%' . $search . '%');
            });
        }

        $usuarios = $baseQuery->get()->map(function (Usuario $usuario) {
            $rol = optional($usuario->roles->first())->nombre ?? 'usuario';

            return [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'rol' => $rol,
                'estado' => $usuario->esta_activo ? 'activo' : 'suspendido',
                'suspendido_hasta' => $usuario->suspendido_hasta ? $usuario->suspendido_hasta->toIso8601String() : null,
                'fecha_registro' => optional($usuario->created_at)->toDateString(),
                'created_at' => optional($usuario->created_at)->toIso8601String(),
            ];
        })->values();

        // Conteos globales (no dependen del search)
        $total = Usuario::count();
        $activos = Usuario::where('esta_activo', true)->count();
        $suspendidos = Usuario::where('esta_activo', false)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'total' => $total,
                    'activos' => $activos,
                    'suspendidos' => $suspendidos,
                ],
                'usuarios' => $usuarios,
            ],
        ]);
    }

    /**
     * PUT /api/admin/usuarios/{id}/estado
     * Body: usuario_id (admin), esta_activo (bool)
     */
    public function actualizarEstado(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
            'esta_activo' => 'required|boolean',
            'suspension_days' => 'nullable|integer|min:1|max:3650',
        ]);

        $adminId = (int) $request->input('usuario_id');
        $nuevoEstado = (bool) $request->input('esta_activo');
        $suspensionDays = $request->input('suspension_days');

        if ($adminId === $id && $nuevoEstado === false) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes suspender tu propia cuenta.',
            ], 400);
        }

        $usuario = Usuario::find($id);
        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado',
            ], 404);
        }

        DB::beginTransaction();
        try {
            $usuario->esta_activo = $nuevoEstado;

            // Si se reactiva, limpiar suspensión.
            if ($nuevoEstado === true) {
                $usuario->suspendido_hasta = null;
            } else {
                // Si se suspende, opcionalmente establecer vencimiento.
                // - suspension_days = entero -> suspensión temporal
                // - suspension_days = null -> suspensión permanente
                if ($suspensionDays !== null) {
                    $usuario->suspendido_hasta = Carbon::now()->addDays((int) $suspensionDays);
                } else {
                    $usuario->suspendido_hasta = null;
                }

                // Forzar "logout" inmediato: marcar offline y revocar sesiones/tokens.
                $usuario->en_linea = false;

                // Eliminar sesiones de dispositivos registradas
                SesionDispositivo::where('usuario_id', $usuario->id)->delete();

                // Revocar tokens de Sanctum si existen (tokenable_type/tokenable_id)
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', Usuario::class)
                    ->where('tokenable_id', $usuario->id)
                    ->delete();
            }

            $usuario->save();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'No se pudo actualizar el estado del usuario',
                'error' => $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $nuevoEstado ? 'Usuario reactivado' : 'Usuario suspendido',
            'data' => [
                'id' => $usuario->id,
                'esta_activo' => (bool) $usuario->esta_activo,
                'suspendido_hasta' => $usuario->suspendido_hasta ? Carbon::parse($usuario->suspendido_hasta)->toIso8601String() : null,
            ],
        ]);
    }
}

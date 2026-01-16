<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Reporte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Traits\RetryDatabaseConnection;
use Carbon\Carbon;

class SoporteController extends Controller
{
    use RetryDatabaseConnection;

    /**
     * Obtener configuración del agente de soporte
     */
    public function getConfig(Request $request)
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
                    'estado' => $usuario->soporte_estado ?? 'activo',
                    'sonido_reportes' => $usuario->soporte_sonido_reportes ?? true,
                    'auto_asignacion' => $usuario->soporte_auto_asignacion ?? true,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener config de soporte: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener configuración'
            ], 500);
        }
    }

    /**
     * Actualizar estado de disponibilidad
     */
    public function updateEstado(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
                'estado' => 'required|in:activo,ocupado,pausado'
            ]);

            $usuario = $this->retryOnDisconnect(function() use ($request) {
                return Usuario::find($request->usuario_id);
            });

            $usuario->soporte_estado = $request->estado;
            $usuario->soporte_ultimo_estado_at = now();
            $usuario->save();

            Log::info("Soporte {$request->usuario_id} cambió estado a: {$request->estado}");

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado',
                'data' => [
                    'estado' => $usuario->soporte_estado
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al actualizar estado: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar estado'
            ], 500);
        }
    }

    /**
     * Actualizar configuración de trabajo
     */
    public function updateConfig(Request $request)
    {
        try {
            $request->validate([
                'usuario_id' => 'required|exists:usuarios,id',
            ]);

            $usuario = $this->retryOnDisconnect(function() use ($request) {
                return Usuario::find($request->usuario_id);
            });

            if (isset($request->sonido_reportes)) {
                $usuario->soporte_sonido_reportes = $request->sonido_reportes;
            }

            if (isset($request->auto_asignacion)) {
                $usuario->soporte_auto_asignacion = $request->auto_asignacion;
            }

            $usuario->save();

            return response()->json([
                'success' => true,
                'message' => 'Configuración actualizada',
                'data' => [
                    'sonido_reportes' => $usuario->soporte_sonido_reportes,
                    'auto_asignacion' => $usuario->soporte_auto_asignacion,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al actualizar config: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar configuración'
            ], 500);
        }
    }

    /**
     * Obtener estadísticas del agente de soporte
     */
    public function getEstadisticas(Request $request)
    {
        try {
            $usuario_id = $request->query('usuario_id');
            
            if (!$usuario_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID de usuario requerido'
                ], 400);
            }

            // Estadísticas de reportes atendidos
            $hoy = Carbon::today();
            $inicioSemana = Carbon::now()->startOfWeek();

            $reportesHoy = $this->retryOnDisconnect(function() use ($usuario_id, $hoy) {
                return DB::table('reportes')
                    ->where('atendido_por', $usuario_id)
                    ->whereDate('updated_at', $hoy)
                    ->whereIn('estado', ['resuelto', 'escalado'])
                    ->count();
            });

            $reportesSemana = $this->retryOnDisconnect(function() use ($usuario_id, $inicioSemana) {
                return DB::table('reportes')
                    ->where('atendido_por', $usuario_id)
                    ->where('updated_at', '>=', $inicioSemana)
                    ->whereIn('estado', ['resuelto', 'escalado'])
                    ->count();
            });

            // Calcular tiempo promedio de resolución
            $tiempoPromedio = $this->retryOnDisconnect(function() use ($usuario_id, $inicioSemana) {
                return DB::table('reportes')
                    ->where('atendido_por', $usuario_id)
                    ->where('estado', 'resuelto')
                    ->where('updated_at', '>=', $inicioSemana)
                    ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, created_at, updated_at)) as promedio')
                    ->value('promedio');
            });

            $tiempoPromedioFormateado = $tiempoPromedio 
                ? round($tiempoPromedio) . ' min' 
                : '0 min';

            return response()->json([
                'success' => true,
                'data' => [
                    'reportes_hoy' => $reportesHoy ?? 0,
                    'reportes_semana' => $reportesSemana ?? 0,
                    'tiempo_promedio' => $tiempoPromedioFormateado,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener estadísticas: ' . $e->getMessage());
            return response()->json([
                'success' => true,
                'data' => [
                    'reportes_hoy' => 0,
                    'reportes_semana' => 0,
                    'tiempo_promedio' => '0 min',
                ]
            ]);
        }
    }

    /**
     * Obtener lista de agentes de soporte activos (para admin)
     */
    public function getAgentesActivos(Request $request)
    {
        try {
            $agentes = $this->retryOnDisconnect(function() {
                return Usuario::whereHas('roles', function($q) {
                    $q->where('nombre', 'soporte');
                })
                ->select('id', 'nombre', 'correo', 'soporte_estado', 'soporte_ultimo_estado_at')
                ->get()
                ->map(function($agente) {
                    // Contar reportes asignados pendientes
                    $pendientes = DB::table('reportes')
                        ->where('atendido_por', $agente->id)
                        ->where('estado', 'revision')
                        ->count();
                    
                    return [
                        'id' => $agente->id,
                        'nombre' => $agente->nombre,
                        'correo' => $agente->correo,
                        'estado' => $agente->soporte_estado ?? 'activo',
                        'reportes_pendientes' => $pendientes,
                        'ultimo_estado' => $agente->soporte_ultimo_estado_at,
                    ];
                });
            });

            return response()->json([
                'success' => true,
                'data' => $agentes
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener agentes: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener agentes'
            ], 500);
        }
    }
}

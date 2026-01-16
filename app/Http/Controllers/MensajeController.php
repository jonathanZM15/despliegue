<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use App\Models\Interaccion;
use App\Models\Mensaje;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class MensajeController extends Controller
{
    private function tieneMatchActivo(int $usuarioA, int $usuarioB): bool
    {
        $ids = [$usuarioA, $usuarioB];
        sort($ids);

        $cacheKey = "match_activo:{$ids[0]}:{$ids[1]}";

        return Cache::remember($cacheKey, 60, function () use ($usuarioA, $usuarioB) {
            $count = Interaccion::where('tipo', 'like')
                ->where('es_match', true)
                ->where(function ($q) use ($usuarioA, $usuarioB) {
                    $q->where('usuario_origen_id', $usuarioA)
                        ->where('usuario_destino_id', $usuarioB)
                        ->orWhere(function ($q) use ($usuarioA, $usuarioB) {
                            $q->where('usuario_origen_id', $usuarioB)
                                ->where('usuario_destino_id', $usuarioA);
                        });
                })
                ->count();

            return $count >= 2;
        });
    }

    /**
     * Descargar/ver una foto enviada en chat.
     * GET /api/mensajes/{id}/foto
     */
    public function foto(Request $request, int $id)
    {
        $usuarioId = (int) $request->input('usuario_id');

        $mensaje = Mensaje::find($id);
        if (!$mensaje) {
            return response()->json([
                'success' => false,
                'message' => 'Mensaje no encontrado',
            ], 404);
        }

        if (($mensaje->tipo ?? 'texto') !== 'foto' || empty($mensaje->foto_path)) {
            return response()->json([
                'success' => false,
                'message' => 'El mensaje no contiene una foto',
            ], 404);
        }

        $conversacion = Conversacion::where('id', $mensaje->conversacion_id)
            ->where(function ($q) use ($usuarioId) {
                $q->where('usuario1_id', $usuarioId)
                    ->orWhere('usuario2_id', $usuarioId);
            })
            ->first();

        if (!$conversacion || !$conversacion->activa) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado',
            ], 403);
        }

        $otroUsuarioId = (int) $conversacion->getOtroUsuarioId($usuarioId);
        if (!$this->tieneMatchActivo($usuarioId, $otroUsuarioId)) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado',
            ], 403);
        }

        $disk = Storage::disk('local');

        if (!$disk->exists($mensaje->foto_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Archivo no encontrado',
            ], 404);
        }

        $fullPath = $disk->path($mensaje->foto_path);

        return response()->file($fullPath);
    }
}

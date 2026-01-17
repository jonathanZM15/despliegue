<?php

namespace App\Http\Controllers;

use App\Models\Interaccion;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminStatsController extends Controller
{
    /**
     * GET /api/admin/stats
     * Requiere middleware user.session + admin
     */
    public function stats(Request $request): JsonResponse
    {
        $request->validate([
            'usuario_id' => 'required|exists:usuarios,id',
        ]);

        $activeWindowMinutes = 15;

        $usuariosTotal = Usuario::query()
            ->whereHas('roles', function ($q) {
                $q->where('nombre', 'usuario');
            })
            ->count();

        $usuariosActivos = Usuario::query()
            ->whereHas('roles', function ($q) {
                $q->where('nombre', 'usuario');
            })
            ->where('ultima_actividad', '>=', now()->subMinutes($activeWindowMinutes))
            ->count();

        // Contamos los matches formados hoy.
        // En este sistema el match se marca cuando ocurre el segundo like,
        // por lo que se refleja en la interacción creada hoy con es_match=true.
        $matchesHoy = Interaccion::query()
            ->where('es_match', true)
            ->whereDate('created_at', today())
            ->whereHas('usuarioOrigen.roles', function ($q) {
                $q->where('nombre', 'usuario');
            })
            ->whereHas('usuarioDestino.roles', function ($q) {
                $q->where('nombre', 'usuario');
            })
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'totalUsuarios' => $usuariosTotal,
                'usuariosActivos' => $usuariosActivos,
                'matchesHoy' => $matchesHoy,
                // Aún no se calcula desde BD (pendiente)
                'reportesPendientes' => 3,
            ],
        ]);
    }
}

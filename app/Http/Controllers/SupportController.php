<?php

namespace App\Http\Controllers;

use App\Models\TicketSoporte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * SupportController
 * Maneja las consultas y reportes de problemas de los usuarios
 */
class SupportController extends Controller
{
    /**
     * Enviar una consulta al equipo de soporte
     */
    public function enviarConsulta(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'categoria' => 'required|string|max:50',
            'prioridad' => 'required|in:baja,media,alta',
            'asunto' => 'required|string|max:255',
            'mensaje' => 'required|string|min:20|max:2000',
            'email_contacto' => 'nullable|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $usuario = Auth::user();

            $ticket = TicketSoporte::create([
                'usuario_id' => $usuario->id,
                'tipo' => 'consulta',
                'categoria' => $request->categoria,
                'prioridad' => $request->prioridad,
                'asunto' => $request->asunto,
                'mensaje' => $request->mensaje,
                'email_contacto' => $request->email_contacto ?? $usuario->email,
                'estado' => 'abierto',
            ]);

            // Notificar a agentes de soporte disponibles (opcional)
            $this->notificarAgentes($ticket);

            return response()->json([
                'success' => true,
                'message' => 'Consulta enviada correctamente',
                'data' => [
                    'ticket_id' => $ticket->id,
                    'numero_ticket' => 'TKT-' . str_pad($ticket->id, 6, '0', STR_PAD_LEFT),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar la consulta',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reportar un problema técnico / bug
     */
    public function reportarProblema(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tipo_problema' => 'required|string|max:50',
            'frecuencia' => 'required|string|max:50',
            'descripcion' => 'required|string|min:20|max:2000',
            'pasos_reproducir' => 'nullable|string|max:2000',
            'screenshots' => 'nullable|array|max:3',
            'device_info' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $usuario = Auth::user();

            // Procesar screenshots si vienen en base64
            $screenshotUrls = [];
            if ($request->has('screenshots') && is_array($request->screenshots)) {
                foreach ($request->screenshots as $index => $screenshot) {
                    if (isset($screenshot['base64'])) {
                        $imageData = base64_decode($screenshot['base64']);
                        $fileName = 'tickets/' . $usuario->id . '/' . Str::uuid() . '.jpg';
                        Storage::disk('public')->put($fileName, $imageData);
                        $screenshotUrls[] = Storage::disk('public')->url($fileName);
                    }
                }
            }

            // Determinar prioridad basada en el tipo de problema
            $prioridad = 'media';
            if (in_array($request->tipo_problema, ['crash', 'error'])) {
                $prioridad = 'alta';
            } elseif ($request->tipo_problema === 'visual') {
                $prioridad = 'baja';
            }

            // Determinar prioridad basada en frecuencia
            if ($request->frecuencia === 'siempre') {
                $prioridad = 'alta';
            }

            $ticket = TicketSoporte::create([
                'usuario_id' => $usuario->id,
                'tipo' => 'problema',
                'categoria' => $request->tipo_problema,
                'prioridad' => $prioridad,
                'asunto' => $this->generarAsuntoProblema($request->tipo_problema),
                'mensaje' => $request->descripcion,
                'pasos_reproducir' => $request->pasos_reproducir,
                'screenshots' => !empty($screenshotUrls) ? $screenshotUrls : null,
                'device_info' => $request->device_info,
                'email_contacto' => $usuario->email,
                'estado' => 'abierto',
            ]);

            // Notificar a agentes de soporte técnico
            $this->notificarAgentes($ticket);

            return response()->json([
                'success' => true,
                'message' => 'Reporte enviado correctamente',
                'data' => [
                    'ticket_id' => $ticket->id,
                    'numero_ticket' => 'BUG-' . str_pad($ticket->id, 6, '0', STR_PAD_LEFT),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar el reporte',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener tickets del usuario actual
     */
    public function getMisTickets(Request $request)
    {
        try {
            $usuario = Auth::user();

            $tickets = TicketSoporte::where('usuario_id', $usuario->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($ticket) {
                    return [
                        'id' => $ticket->id,
                        'numero' => ($ticket->tipo === 'problema' ? 'BUG-' : 'TKT-') . str_pad($ticket->id, 6, '0', STR_PAD_LEFT),
                        'tipo' => $ticket->tipo,
                        'categoria' => $ticket->categoria,
                        'asunto' => $ticket->asunto,
                        'estado' => $ticket->estado,
                        'prioridad' => $ticket->prioridad,
                        'fecha_creacion' => $ticket->created_at->format('d/m/Y H:i'),
                        'tiene_respuesta' => !empty($ticket->respuesta_agente),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $tickets,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los tickets',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener detalle de un ticket
     */
    public function getTicket($ticketId)
    {
        try {
            $usuario = Auth::user();

            $ticket = TicketSoporte::where('id', $ticketId)
                ->where('usuario_id', $usuario->id)
                ->with(['agente:id,nombre,foto_url'])
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $ticket->id,
                    'numero' => ($ticket->tipo === 'problema' ? 'BUG-' : 'TKT-') . str_pad($ticket->id, 6, '0', STR_PAD_LEFT),
                    'tipo' => $ticket->tipo,
                    'categoria' => $ticket->categoria,
                    'prioridad' => $ticket->prioridad,
                    'asunto' => $ticket->asunto,
                    'mensaje' => $ticket->mensaje,
                    'pasos_reproducir' => $ticket->pasos_reproducir,
                    'screenshots' => $ticket->screenshots,
                    'device_info' => $ticket->device_info,
                    'estado' => $ticket->estado,
                    'agente' => $ticket->agente ? [
                        'id' => $ticket->agente->id,
                        'nombre' => $ticket->agente->nombre,
                        'foto_url' => $ticket->agente->foto_url,
                    ] : null,
                    'respuesta_agente' => $ticket->respuesta_agente,
                    'fecha_creacion' => $ticket->created_at->format('d/m/Y H:i'),
                    'fecha_asignacion' => $ticket->fecha_asignacion?->format('d/m/Y H:i'),
                    'fecha_resolucion' => $ticket->fecha_resolucion?->format('d/m/Y H:i'),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket no encontrado',
            ], 404);
        }
    }

    /**
     * Generar asunto para reporte de problema
     */
    private function generarAsuntoProblema($tipoProblema)
    {
        $asuntos = [
            'crash' => 'La aplicación se cierra inesperadamente',
            'lento' => 'Problemas de rendimiento - App lenta',
            'error' => 'Mensaje de error en la aplicación',
            'visual' => 'Error visual / Problema de interfaz',
            'funcionalidad' => 'Funcionalidad no funciona correctamente',
            'otro' => 'Problema técnico reportado',
        ];

        return $asuntos[$tipoProblema] ?? 'Problema técnico reportado';
    }

    /**
     * Notificar a agentes de soporte disponibles
     */
    private function notificarAgentes(TicketSoporte $ticket)
    {
        // Aquí podrías implementar la lógica para notificar a los agentes
        // Por ejemplo, enviar una notificación push o email a los agentes disponibles
        // Por ahora solo lo dejamos como placeholder

        // Ejemplo:
        // $agentes = Usuario::whereHas('rol', function ($q) {
        //     $q->where('nombre', 'soporte');
        // })->whereHas('soporteConfig', function ($q) {
        //     $q->where('estado_disponibilidad', 'disponible');
        // })->get();
        //
        // foreach ($agentes as $agente) {
        //     // Enviar notificación
        // }
    }
}

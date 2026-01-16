<?php

namespace App\Jobs;

use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EnviarNotificacionMensaje implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $emisorId;
    public int $receptorId;
    public int $conversacionId;
    public string $preview;

    public function __construct(int $emisorId, int $receptorId, int $conversacionId, string $preview)
    {
        $this->emisorId = $emisorId;
        $this->receptorId = $receptorId;
        $this->conversacionId = $conversacionId;
        $this->preview = $preview;
    }

    public function handle(NotificacionService $notificacionService): void
    {
        try {
            $emisor = Usuario::find($this->emisorId);
            $receptor = Usuario::find($this->receptorId);

            if (!$emisor || !$receptor) {
                return;
            }

            $notificacionService->notificarMensaje($emisor, $receptor, $this->conversacionId, $this->preview);
        } catch (\Throwable $e) {
            Log::error('Error en EnviarNotificacionMensaje: ' . $e->getMessage());
        }
    }
}

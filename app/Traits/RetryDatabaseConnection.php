<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

trait RetryDatabaseConnection
{
    /**
     * Ejecuta una operación de base de datos con reintentos automáticos
     * Útil para bases de datos en servicios gratuitos que se desconectan por inactividad
     *
     * @param callable $callback
     * @param int $maxRetries
     * @param int $delayMs Delay en milisegundos entre reintentos
     * @return mixed
     * @throws \Exception
     */
    protected function retryOnConnectionError(callable $callback, int $maxRetries = 3, int $delayMs = 500)
    {
        $lastException = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                // Reconectar si es necesario
                if ($attempt > 1) {
                    DB::reconnect();
                    usleep($delayMs * 1000); // Convertir a microsegundos
                }

                return $callback();

            } catch (\Exception $e) {
                $lastException = $e;
                $errorMessage = strtolower($e->getMessage());

                // Solo reintentar si es un error de conexión
                $isConnectionError = 
                    str_contains($errorMessage, 'ssl connection') ||
                    str_contains($errorMessage, 'connection') ||
                    str_contains($errorMessage, 'gone away') ||
                    str_contains($errorMessage, 'lost connection') ||
                    str_contains($errorMessage, 'server has gone') ||
                    str_contains($errorMessage, 'connection reset') ||
                    str_contains($errorMessage, 'broken pipe') ||
                    str_contains($errorMessage, 'connection refused') ||
                    str_contains($errorMessage, '08006') || // PostgreSQL connection error code
                    str_contains($errorMessage, '57p01') || // PostgreSQL admin shutdown
                    str_contains($errorMessage, '08003');   // PostgreSQL connection does not exist

                if (!$isConnectionError || $attempt === $maxRetries) {
                    throw $e;
                }

                \Log::warning("Intento de reconexión {$attempt}/{$maxRetries} - Error: " . $e->getMessage());
            }
        }

        throw $lastException;
    }
}

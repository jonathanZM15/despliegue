<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Construye una URL pública a un archivo en /storage.
     * Asume que el archivo está en el disk "public" y expuesto por `php artisan storage:link`.
     */
    protected function storageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $host = request()->getSchemeAndHttpHost();
        return $host . '/storage/' . ltrim($path, '/');
    }
}

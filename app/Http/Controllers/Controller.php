<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Construye una URL pública a un archivo en /storage.
     * Asume que el archivo está en el disk "public" y expuesto por `php artisan storage:link`.
     * 
     * Usa la IP/puerto del request para que funcione desde dispositivos móviles.
     */
    protected function storageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        // Si ya es una URL completa, retornarla
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Obtener el host real del request (funciona con dispositivos móviles)
        $request = request();
        $scheme = $request->getScheme();
        $host = $request->getHost();
        $port = $request->getPort();

        // Construir URL base con esquema y host
        $baseUrl = "{$scheme}://{$host}";
        
        // Agregar puerto solo si no es el puerto estándar
        if ($port && $port != 80 && $port != 443) {
            $baseUrl .= ":{$port}";
        }

        // Limpiar el path
        $cleanPath = ltrim($path, '/');
        
        // Si el path ya incluye 'storage/', no duplicarlo
        if (str_starts_with($cleanPath, 'storage/')) {
            return "{$baseUrl}/{$cleanPath}";
        }

        return "{$baseUrl}/storage/{$cleanPath}";
    }
}

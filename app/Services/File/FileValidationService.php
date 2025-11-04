<?php

namespace App\Services\File;

use App\Exceptions\BlockedExtensionException;
use App\Models\BlockedExtension;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class FileValidationService
{
    /**
     * Validate file extension.
     *
     * @throws BlockedExtensionException
     */
    public function validateExtension(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (BlockedExtension::isBlocked($extension)) {
            $blockedExtension = BlockedExtension::active()
                ->where('extension', $extension)
                ->first();

            throw new BlockedExtensionException(
                $extension,
                $file->getClientOriginalName(),
                $blockedExtension->reason ?? null
            );
        }
        
        // Si es un ZIP, validar su contenido
        if ($this->isZipFile($file)) {
            $this->validateZipContents($file);
        }
    }
    
    /**
     * Validate ZIP file contents for blocked extensions.
     *
     * @throws BlockedExtensionException
     */
    public function validateZipContents(UploadedFile $file): void
    {
        $zip = new ZipArchive();
        $zipPath = $file->getRealPath();
        
        \Log::info('🔍 Validando contenido de ZIP', ['path' => $zipPath, 'exists' => file_exists($zipPath)]);
        
        $result = $zip->open($zipPath);
        
        if ($result !== true) {
            \Log::error('No se pudo abrir ZIP', ['result' => $result, 'path' => $zipPath]);
            // No hacer nada, permitir la subida del ZIP si no se puede abrir
            return;
        }
        
        \Log::info('📦 Archivos en ZIP: ' . $zip->numFiles);
        
        $blockedFile = null;
        
        // Iterar sobre todos los archivos dentro del ZIP
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            
            // Obtener la extensión del archivo interno
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            \Log::info('Archivo en ZIP', ['nombre' => $filename, 'extension' => $extension]);
            
            // Verificar si la extensión está bloqueada
            if ($extension && BlockedExtension::isBlocked($extension)) {
                $blockedExtension = BlockedExtension::active()
                    ->where('extension', $extension)
                    ->first();
                
                \Log::warning('Extensión bloqueada encontrada', ['extension' => $extension, 'archivo' => $filename]);
                
                // Guardar info del archivo bloqueado para lanzar excepción después de cerrar el ZIP
                $blockedFile = [
                    'extension' => $extension,
                    'filename' => $filename,
                    'reason' => $blockedExtension->reason ?? 'Extensión no permitida dentro de archivos comprimidos'
                ];
                break; // Salir del loop
            }
        }
        
        // Cerrar el ZIP siempre
        if ($zip) {
            @$zip->close(); // Usar @ para suprimir errores si ya está cerrado
        }
        
        // Si se encontró un archivo bloqueado, lanzar la excepción
        if ($blockedFile) {
            throw new BlockedExtensionException(
                $blockedFile['extension'],
                "{$blockedFile['filename']}' dentro del ZIP",
                $blockedFile['reason']
            );
        }
        
        \Log::info('ZIP validado correctamente, no tiene archivos bloqueados');
    }

    /**
     * Validate multiple files.
     *
     * @param UploadedFile[] $files
     * @throws BlockedExtensionException
     */
    public function validateMultipleExtensions(array $files): void
    {
        foreach ($files as $file) {
            $this->validateExtension($file);
        }
    }

    /**
     * Check if file is a ZIP.
     */
    public function isZipFile(UploadedFile $file): bool
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();

        return $extension === 'zip' || 
               in_array($mimeType, [
                   'application/zip',
                   'application/x-zip-compressed',
                   'multipart/x-zip'
               ]);
    }

    /**
     * Validate file size.
     */
    public function validateFileSize(UploadedFile $file, int $maxSizeBytes): bool
    {
        return $file->getSize() <= $maxSizeBytes;
    }

    /**
     * Get safe filename (sanitized).
     */
    public function getSafeFileName(string $originalName): string
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $filename = pathinfo($originalName, PATHINFO_FILENAME);
        
        // Sanitizar nombre
        $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $filename);
        $filename = preg_replace('/_+/', '_', $filename);
        $filename = trim($filename, '_');
        
        // Si el nombre quedó vacío, usar timestamp
        if (empty($filename)) {
            $filename = 'file_' . time();
        }
        
        return $filename . '.' . $extension;
    }

    /**
     * Generate unique stored filename.
     */
    public function generateStoredFileName(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $hash = hash('sha256', $file->getClientOriginalName() . time() . uniqid());
        
        return substr($hash, 0, 40) . '.' . $extension;
    }
}

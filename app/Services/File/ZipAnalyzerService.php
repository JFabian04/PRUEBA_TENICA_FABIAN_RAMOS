<?php

namespace App\Services\File;

use App\Exceptions\ZipValidationException;
use App\Models\BlockedExtension;
use ZipArchive;

class ZipAnalyzerService
{
    /**
     * Analyze ZIP file content and validate extensions.
     *
     * @throws ZipValidationException
     */
    public function analyzeAndValidate(string $zipPath): array
    {
        if (!class_exists('ZipArchive')) {
            throw new \RuntimeException('ZipArchive extension is not installed');
        }

        $zip = new ZipArchive();
        
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo ZIP');
        }

        $contents = [];
        $blockedFiles = [];
        $blockedExtensions = BlockedExtension::getBlockedList();

        // Iterar sobre todos los archivos en el ZIP
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $fileName = $stat['name'];
            
            // Ignorar directorios
            if (substr($fileName, -1) === '/') {
                continue;
            }

            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            $fileInfo = [
                'name' => $fileName,
                'extension' => $extension,
                'size' => $stat['size'],
                'is_blocked' => false,
            ];

            // Verificar si la extensión está bloqueada
            if (in_array($extension, $blockedExtensions)) {
                $fileInfo['is_blocked'] = true;
                $blockedFiles[] = $fileInfo;
            }

            $contents[] = $fileInfo;
        }

        $zip->close();

        // Si hay archivos bloqueados, lanzar excepción
        if (!empty($blockedFiles)) {
            $firstBlocked = $blockedFiles[0];
            throw new ZipValidationException(
                $firstBlocked['name'],
                $firstBlocked['extension'],
                array_column($blockedFiles, 'name')
            );
        }

        return $contents;
    }

    /**
     * Get list of files inside ZIP without validation.
     */
    public function getZipContents(string $zipPath): array
    {
        $zip = new ZipArchive();
        
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo ZIP');
        }

        $contents = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $fileName = $stat['name'];
            
            if (substr($fileName, -1) === '/') {
                continue;
            }

            $contents[] = [
                'name' => $fileName,
                'extension' => strtolower(pathinfo($fileName, PATHINFO_EXTENSION)),
                'size' => $stat['size'],
            ];
        }

        $zip->close();

        return $contents;
    }
}

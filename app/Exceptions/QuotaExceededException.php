<?php

namespace App\Exceptions;

class QuotaExceededException extends FileUploadException
{
    public function __construct(int $quotaBytes, int $usedBytes, int $fileSize)
    {
        $quotaMb = round($quotaBytes / 1024 / 1024, 2);
        $usedMb = round($usedBytes / 1024 / 1024, 2);
        $fileMb = round($fileSize / 1024 / 1024, 2);
        
        $message = sprintf(
            'Cuota de almacenamiento (%s MB) excedida. Uso actual: %s MB, Archivo: %s MB',
            $quotaMb,
            $usedMb,
            $fileMb
        );

        parent::__construct($message, [
            'quota_bytes' => $quotaBytes,
            'quota_mb' => $quotaMb,
            'used_bytes' => $usedBytes,
            'used_mb' => $usedMb,
            'file_size_bytes' => $fileSize,
            'file_size_mb' => $fileMb,
        ], 413);
    }
}

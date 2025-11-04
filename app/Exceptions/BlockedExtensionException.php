<?php

namespace App\Exceptions;

class BlockedExtensionException extends FileUploadException
{
    public function __construct(string $extension, string $fileName = '', ?string $reason = null)
    {
        $message = $fileName 
            ? sprintf("El archivo '%s' tiene una extensión no permitida: .%s", $fileName, $extension)
            : sprintf("El tipo de archivo '.%s' no está permitido", $extension);

        if ($reason) {
            $message .= ". Razón: {$reason}";
        }

        parent::__construct($message, [
            'extension' => $extension,
            'file_name' => $fileName,
            'reason' => $reason,
        ], 415);
    }
}

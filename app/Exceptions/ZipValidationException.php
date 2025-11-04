<?php

namespace App\Exceptions;

class ZipValidationException extends FileUploadException
{
    public function __construct(string $blockedFile, string $extension, array $allBlockedFiles = [])
    {
        $message = sprintf(
            "'%s' dentro del .zip no está permitido (extensión: .%s)",
            $blockedFile,
            $extension
        );

        parent::__construct($message, [
            'blocked_file' => $blockedFile,
            'extension' => $extension,
            'all_blocked_files' => $allBlockedFiles,
        ], 415);
    }
}

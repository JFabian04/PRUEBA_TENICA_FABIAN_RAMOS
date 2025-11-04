<?php

namespace App\Exceptions;

use Exception;

class FileUploadException extends Exception
{
    protected $details;

    public function __construct(string $message, array $details = [], int $code = 400)
    {
        parent::__construct($message, $code);
        $this->details = $details;
    }

    public function getDetails(): array
    {
        return $this->details;
    }

    public function render()
    {
        return response()->json([
            'success' => false,
            'error' => $this->getMessage(),
            'details' => $this->details,
        ], $this->getCode());
    }
}

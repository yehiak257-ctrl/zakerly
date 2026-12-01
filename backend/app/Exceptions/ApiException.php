<?php

namespace App\Exceptions;

use Exception;

class ApiException extends Exception
{
    public function __construct(string $message, int $status = 422)
    {
        parent::__construct($message, $status);
    }

    public function render()
    {
        return response()->json([
            'message' => $this->getMessage()
        ], $this->getCode());
    }
}

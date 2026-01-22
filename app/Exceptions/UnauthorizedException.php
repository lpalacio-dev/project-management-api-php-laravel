<?php

namespace App\Exceptions;

use Exception;

class UnauthorizedException extends Exception
{
    /**
     * Constructor
     */
    public function __construct(string $message = "No autorizado", int $code = 403)
    {
        parent::__construct($message, $code);
    }

    /**
     * Renderizar respuesta HTTP
     */
    public function render()
    {
        return response()->json([
            'message' => $this->message,
            'error' => 'Forbidden'
        ], 403);
    }
}
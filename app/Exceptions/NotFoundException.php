<?php

namespace App\Exceptions;

use Exception;

class NotFoundException extends Exception
{
    /**
     * Constructor
     */
    public function __construct(string $message = "Recurso no encontrado", int $code = 404)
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
            'error' => 'Not Found'
        ], 404);
    }
}
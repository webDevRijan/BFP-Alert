<?php

namespace App\Exceptions;

use RuntimeException;

class AiModuleException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'ai_service_error',
        public readonly int $httpStatus = 500,
    ) {
        parent::__construct($message);
    }
}

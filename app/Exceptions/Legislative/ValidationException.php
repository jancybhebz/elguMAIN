<?php

namespace App\Exceptions\Legislative;

class ValidationException extends LegislativeException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $errorCode = self::LEG_VAL_005,
        string $message = 'Legislative validation requirement not met.',
        array $context = []
    ) {
        parent::__construct($errorCode, $message, 422, $context);
    }
}

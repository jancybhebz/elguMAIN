<?php

namespace App\Exceptions\Legislative;

class AuthorizationException extends LegislativeException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $errorCode = self::LEG_AUTH_002,
        string $message = 'You are not authorized to perform this legislative action.',
        array $context = []
    ) {
        parent::__construct($errorCode, $message, 403, $context);
    }
}

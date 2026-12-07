<?php

namespace App\Exceptions\Legislative;

class StateLockException extends LegislativeException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $errorCode = self::LEG_LOCK_013,
        string $message = 'Record state is locked or transition is not permitted.',
        array $context = []
    ) {
        parent::__construct($errorCode, $message, 409, $context);
    }
}

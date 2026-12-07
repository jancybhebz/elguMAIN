<?php

namespace App\Exceptions\Legislative;

class StatutoryRuleException extends LegislativeException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $errorCode = self::LEG_RA7160_009,
        string $message = 'RA 7160 statutory rule violation.',
        array $context = []
    ) {
        parent::__construct($errorCode, $message, 422, $context);
    }
}

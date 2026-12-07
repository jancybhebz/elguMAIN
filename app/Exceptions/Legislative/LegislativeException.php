<?php

namespace App\Exceptions\Legislative;

use RuntimeException;

class LegislativeException extends RuntimeException
{
    public const LEG_AUTH_001 = 'LEG_AUTH_001'; // Unauthenticated or missing legislative role
    public const LEG_AUTH_002 = 'LEG_AUTH_002'; // Role not authorized for this state transition
    public const LEG_AUTH_003 = 'LEG_AUTH_003'; // Not assigned committee chair or staff
    public const LEG_AUTH_004 = 'LEG_AUTH_004'; // Not measure author/endorser

    public const LEG_VAL_005 = 'LEG_VAL_005'; // Missing draft version or principal author
    public const LEG_VAL_006 = 'LEG_VAL_006'; // Missing signed committee report or amended version
    public const LEG_VAL_007 = 'LEG_VAL_007'; // Missing veto message PDF or reference number
    public const LEG_VAL_008 = 'LEG_VAL_008'; // Missing mandatory publication fields for penal/tax ordinance

    public const LEG_RA7160_009 = 'LEG_RA7160_009'; // 3-day Clean Copy rule violation without urgency cert
    public const LEG_RA7160_010 = 'LEG_RA7160_010'; // Quorum not met (Sec. 53)
    public const LEG_RA7160_011 = 'LEG_RA7160_011'; // Required vote threshold not met
    public const LEG_RA7160_012 = 'LEG_RA7160_012'; // Vice Mayor tie-breaker prohibited on all-members/supermajority

    public const LEG_LOCK_013 = 'LEG_LOCK_013'; // Invalid state machine transition
    public const LEG_LOCK_014 = 'LEG_LOCK_014'; // Voting is locked or session not open for voting
    public const LEG_LOCK_015 = 'LEG_LOCK_015'; // Measure not calendared in active session OoB
    public const LEG_LOCK_016 = 'LEG_LOCK_016'; // Immutable record (audit log / enacted measure)

    protected string $errorCode;
    protected int $httpStatus;
    /** @var array<string, mixed> */
    protected array $context;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $errorCode,
        string $message,
        int $httpStatus = 422,
        array $context = []
    ) {
        parent::__construct($message, 0);
        $this->errorCode  = $errorCode;
        $this->httpStatus = $httpStatus;
        $this->context    = $context;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }
}

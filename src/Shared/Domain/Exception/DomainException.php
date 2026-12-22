<?php

namespace App\Shared\Domain\Exception;

/**
 * Règle métier violée (HTTP 400 par défaut). Les sous-classes précisent le code HTTP.
 */
class DomainException extends \DomainException
{
    public function __construct(string $message, private readonly int $httpStatus = 400)
    {
        parent::__construct($message);
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}

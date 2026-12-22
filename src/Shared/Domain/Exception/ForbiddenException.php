<?php

namespace App\Shared\Domain\Exception;

final class ForbiddenException extends DomainException
{
    public function __construct(string $message = 'Vous n\'avez pas le droit d\'effectuer cette action.')
    {
        parent::__construct($message, 403);
    }
}

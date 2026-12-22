<?php

namespace App\Shared\Domain\Exception;

final class NotFoundException extends DomainException
{
    public function __construct(string $objet, int|string $identifiant)
    {
        parent::__construct(sprintf('%s introuvable : %s.', $objet, $identifiant), 404);
    }
}

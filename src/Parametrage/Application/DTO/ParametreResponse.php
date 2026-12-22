<?php

namespace App\Parametrage\Application\DTO;

use App\Parametrage\Domain\Entity\Parametre;

final readonly class ParametreResponse
{
    public function __construct(public string $cle, public string $valeur, public string $description)
    {
    }

    public static function from(Parametre $parametre): self
    {
        return new self($parametre->getCle(), $parametre->getValeur(), $parametre->getDescription());
    }
}

<?php

namespace App\Parametrage\Application\DTO;

use App\Parametrage\Domain\Entity\JourFerie;

final readonly class JourFerieResponse
{
    public function __construct(public int $id, public string $date, public string $libelle)
    {
    }

    public static function from(JourFerie $jour): self
    {
        return new self((int) $jour->getId(), $jour->getDate()->format('Y-m-d'), $jour->getLibelle());
    }
}

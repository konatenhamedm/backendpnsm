<?php

namespace App\Projet\Application\DTO;

use App\Projet\Domain\Enum\TypeLien;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class LienRequest
{
    public function __construct(public TypeLien $type = TypeLien::MISSION, #[Assert\Positive] public int $objetId = 0)
    {
    }
}

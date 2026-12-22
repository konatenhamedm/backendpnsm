<?php

namespace App\Organisation\Application\DTO\Unite;

use App\Organisation\Domain\Entity\Unite;

final readonly class UniteResponse
{
    public function __construct(
        public int $id,
        public string $code,
        public string $nom,
        public string $type,
        public string $site,
        public ?int $responsableId,
        public ?string $responsableNom,
        public bool $isActive,
    ) {
    }

    public static function from(Unite $unite): self
    {
        $responsable = $unite->getResponsable();

        return new self(
            (int) $unite->getId(),
            $unite->getCode(),
            $unite->getNom(),
            $unite->getType()->value,
            $unite->getSite()->value,
            $responsable?->getId(),
            $responsable ? trim($responsable->getNom() . ' ' . $responsable->getPrenoms()) : null,
            $unite->isActive(),
        );
    }
}

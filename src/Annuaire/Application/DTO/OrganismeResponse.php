<?php

namespace App\Annuaire\Application\DTO;

use App\Annuaire\Domain\Entity\Organisme;

final readonly class OrganismeResponse
{
    public function __construct(
        public int $id,
        public string $nom,
        public ?string $sigle,
        public string $libelle,
        public string $type,
        public ?string $typeLibelle,
        public ?string $pointFocal,
        public ?string $fonction,
        public ?string $email,
        public ?string $telephone,
        public ?string $adresse,
        public bool $actif,
    ) {
    }

    public static function from(Organisme $o, ?string $typeLibelle): self
    {
        return new self($o->getId(), $o->getNom(), $o->getSigle(), $o->libelle(), $o->getType(), $typeLibelle, $o->getPointFocal(), $o->getFonction(), $o->getEmail(), $o->getTelephone(), $o->getAdresse(), $o->isActive());
    }
}

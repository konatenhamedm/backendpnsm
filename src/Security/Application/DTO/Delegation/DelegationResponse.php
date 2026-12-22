<?php

namespace App\Security\Application\DTO\Delegation;

use App\Security\Domain\Entity\Delegation;

final readonly class DelegationResponse
{
    public function __construct(
        public int $id,
        public string $delegant,
        public string $delegue,
        public string $dateDebut,
        public string $dateFin,
        public string $motif,
        public string $statut,
    ) {
    }

    public static function from(Delegation $d): self
    {
        $aujourdhui = new \DateTimeImmutable('today');

        return new self(
            (int) $d->getId(),
            $d->getDelegant()->getNomComplet(),
            $d->getDelegue()->getNomComplet(),
            $d->getDateDebut()->format('Y-m-d'),
            $d->getDateFin()->format('Y-m-d'),
            $d->getMotif(),
            match (true) {
                $d->getRevoqueeAt() !== null => 'REVOQUEE',
                $d->getDateFin() < $aujourdhui => 'EXPIREE',
                $d->getDateDebut() > $aujourdhui => 'A_VENIR',
                default => 'EN_COURS',
            },
        );
    }
}

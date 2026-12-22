<?php

namespace App\Mission\Application\DTO;

use App\Mission\Domain\Entity\Mission;

/**
 * Ligne de la liste, du calendrier ou du baromètre.
 */
final readonly class MissionResponse
{
    public function __construct(
        public int $id,
        public string $reference,
        public string $type,
        public string $statut,
        public string $objet,
        public string $lieu,
        public string $dateDebut,
        public string $dateFin,
        public string $pole,
        public ?string $chef,
        public int $effectif,
        public ?string $chefPhoto = null,
    ) {
    }

    public static function from(Mission $m): self
    {
        return new self(
            (int) $m->getId(), $m->getReference(), $m->getType()->value, $m->getStatut()->value, $m->getObjet(), $m->getLieu(),
            $m->getDateDebut()->format('Y-m-d'), $m->getDateFin()->format('Y-m-d'), $m->getUnite()->getNom(),
            $m->getChef()?->getAgent()->getPrenoms() . ' ' . $m->getChef()?->getAgent()->getNom(), $m->getMembres()->count(),
            $m->getChef()?->getAgent()->getCompte()?->getPhoto()?->toRfc4122(),
        );
    }
}

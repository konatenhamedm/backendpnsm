<?php

namespace App\Rapport\Application\DTO;

use App\Parametrage\Application\Service\EtatEcheance;
use App\Rapport\Domain\Entity\Rapport;

/**
 * Ligne de la liste et de l'échéancier : l'échéance porte sa couleur et son libellé.
 */
final readonly class RapportResponse
{
    public function __construct(
        public int $id,
        public string $reference,
        public string $type,
        public string $typeLibelle,
        public string $statut,
        public string $titre,
        public string $pole,
        public string $redacteur,
        public string $periodeDebut,
        public string $periodeFin,
        public ?string $echeance,
        public ?EtatEcheance $etat,
    ) {
    }

    public static function from(Rapport $r, ?string $typeLibelle, ?EtatEcheance $etat): self
    {
        return new self(
            (int) $r->getId(), $r->getReference(), $r->getType(), $typeLibelle ?? $r->getType(), $r->getStatut()->value, $r->getTitre(), $r->getUnite()->getNom(),
            $r->getRedacteur()->getNomComplet(), $r->getPeriodeDebut()->format('Y-m-d'), $r->getPeriodeFin()->format('Y-m-d'), $r->getEcheance()?->format('Y-m-d'), $etat,
        );
    }
}

<?php

namespace App\Reunion\Application\DTO;

use App\Reunion\Domain\Entity\Decision;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Enum\StatutDecision;

/**
 * Ligne de la liste ; `decisionsRealisees` sur `decisions` alimente la dernière colonne.
 */
final readonly class ReunionResponse
{
    public function __construct(
        public int $id,
        public string $reference,
        public string $type,
        public string $typeLibelle,
        public string $statut,
        public string $titre,
        public string $lieu,
        public string $debutAt,
        public string $finAt,
        public string $pole,
        public int $participants,
        public int $presents,
        public int $decisions,
        public int $decisionsRealisees,
        public string $organisateur = '',
        public bool $recurrente = false,
    ) {
    }

    public static function from(Reunion $r, ?string $typeLibelle = null): self
    {
        return new self(
            (int) $r->getId(), $r->getReference(), $r->getType(), $typeLibelle ?? $r->getType(), $r->getStatut()->value, $r->getTitre(), $r->getLieu(),
            $r->getDebutAt()->format(\DATE_ATOM), $r->getFinAt()->format(\DATE_ATOM), $r->getUnite()->getNom(),
            $r->getParticipants()->count(), $r->getEmargements()->count(), $r->getDecisions()->count(),
            \count(array_filter($r->getDecisions()->toArray(), static fn (Decision $d) => $d->getStatut() === StatutDecision::REALISEE)),
            $r->getOrganisateur()->getNomComplet(), $r->getSerie() !== null,
        );
    }
}

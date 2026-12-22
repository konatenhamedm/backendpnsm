<?php

namespace App\Accueil\Application\DTO;

use App\Accueil\Domain\Entity\Visiteur;

final readonly class VisiteurResponse
{
    public function __construct(
        public int $id,
        public string $nom,
        public ?string $organisation,
        public ?string $telephone,
        public ?string $pieceIdentite,
        public string $motif,
        public int $personneViseeId,
        public string $personneVisee,
        public string $annoncePar,
        public string $reponse,
        public bool $present,
        public string $arriveeAt,
        public ?string $repondueAt,
        public ?string $departAt,
        public ?int $dureeMinutes,
    ) {
    }

    public static function from(Visiteur $v): self
    {
        $p = $v->getPersonneVisee();
        $fin = $v->getDepartAt();

        return new self(
            $v->getId(), $v->getNom(), $v->getOrganisation(), $v->getTelephone(), $v->getPieceIdentite(), $v->getMotif(),
            $p->getId(), $p->getPrenoms() . ' ' . $p->getNom(), $v->getAnnoncePar()->getNomComplet(),
            $v->getReponse()->value, $v->estPresent(),
            $v->getArriveeAt()->format(\DATE_ATOM), $v->getRepondueAt()?->format(\DATE_ATOM), $fin?->format(\DATE_ATOM),
            $fin === null ? null : (int) round(($fin->getTimestamp() - $v->getArriveeAt()->getTimestamp()) / 60),
        );
    }
}

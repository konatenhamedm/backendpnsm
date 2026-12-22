<?php

namespace App\Guichet\Application\DTO;

use App\Guichet\Domain\Entity\Demande;

final readonly class DemandeResponse
{
    /**
     * @param list<array{libelle: string, valeur: string}> $champs
     * @param list<string> $pieces
     * @param list<string> $actions
     */
    public function __construct(
        public int $id,
        public string $reference,
        public string $statut,
        public string $type,
        public ?string $typeLibelle,
        public string $nom,
        public ?string $organisation,
        public string $email,
        public ?string $telephone,
        public string $objet,
        public ?string $message,
        public ?string $typeOrganisation,
        public ?string $pays,
        public array $champs,
        public array $pieces,
        public int $courrierId,
        public ?string $qualification,
        public ?string $qualificationLibelle,
        public ?string $reponse,
        public ?int $rendezVousId,
        public bool $enRetard,
        public bool $messageNonLu,
        public string $recueAt,
        public array $actions = [],
    ) {
    }

    /**
     * @param list<array{libelle: string, valeur: string}> $champs
     * @param list<string> $actions
     */
    public static function from(Demande $d, ?string $typeLibelle, ?string $qualificationLibelle, array $champs, bool $enRetard, array $actions): self
    {
        return new self(
            $d->getId(), $d->getReference(), $d->getStatut()->value, $d->getType(), $typeLibelle, $d->getNom(), $d->getOrganisation(), $d->getEmail(), $d->getTelephone(),
            $d->getObjet(), $d->getMessage(), $d->getTypeOrganisation(), $d->getPays(), $champs, $d->getPieces(), $d->getCourrier()->getId(), $d->getQualification(), $qualificationLibelle, $d->getReponse(), $d->getRendezVous()?->getId(),
            $enRetard, $d->aMessageNonLu(), $d->getCreatedAt()->format(\DATE_ATOM), $actions,
        );
    }
}

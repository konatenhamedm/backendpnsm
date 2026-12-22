<?php

namespace App\Presence\Application\DTO;

use App\Presence\Domain\Enum\TypeAbsence;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class DemanderAbsenceRequest
{
    public function __construct(
        public TypeAbsence $type = TypeAbsence::CONGE,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateDebut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateFin = null,
        public ?string $motif = null,
        /** Identifiant du fichier déposé (POST /fichiers) : obligatoire pour un arrêt de travail. */
        public ?string $justificatifId = null,
    ) {
    }

    #[Assert\IsTrue(message: 'La date de fin doit suivre la date de début.')]
    public function isPeriodeValide(): bool
    {
        return $this->dateDebut === null || $this->dateFin === null || $this->dateFin >= $this->dateDebut;
    }
}

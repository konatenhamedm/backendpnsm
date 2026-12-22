<?php

namespace App\Security\Application\DTO\Delegation;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateDelegationRequest
{
    public function __construct(
        #[Assert\NotNull]
        public ?int $delegueId = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateDebut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateFin = null,
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $motif = '',
        /** Réservé à l'administrateur : délègue au nom d'un autre compte. */
        public ?int $delegantId = null,
    ) {
    }

    #[Assert\IsTrue(message: 'La date de fin doit suivre la date de début.')]
    public function isPeriodeValide(): bool
    {
        return $this->dateDebut === null || $this->dateFin === null || $this->dateFin >= $this->dateDebut;
    }
}

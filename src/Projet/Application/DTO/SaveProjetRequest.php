<?php

namespace App\Projet\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Fiche d'un projet. Le responsable est, par défaut, celui qui crée le projet. Budget en FCFA.
 */
final readonly class SaveProjetRequest
{
    /**
     * @param list<int> $membreIds
     */
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $titre = '',
        public ?string $description = null,
        #[Assert\Length(max: 160)]
        public ?string $financeur = null,
        #[Assert\PositiveOrZero]
        public ?int $budget = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateDebut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $dateFin = null,
        public ?string $pilier = null,
        #[Assert\Positive]
        public ?int $responsableId = null,
        #[Assert\All([new Assert\Positive()])]
        public array $membreIds = [],
    ) {
    }

    #[Assert\IsTrue(message: 'La date de fin doit suivre la date de début.')]
    public function isPeriodeValide(): bool
    {
        return $this->dateDebut === null || $this->dateFin === null || $this->dateFin >= $this->dateDebut;
    }
}

<?php

namespace App\Reunion\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveReunionRequest
{
    /**
     * @param list<int> $participantIds agents convoqués
     */
    public function __construct(
        #[Assert\NotBlank]
        public string $type = 'INTERNE',
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $titre = '',
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $lieu = '',
        #[Assert\NotNull]
        public ?\DateTimeImmutable $debutAt = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $finAt = null,
        public ?string $ordreDuJour = null,
        #[Assert\Length(max: 60)]
        public ?string $pilier = null,
        #[Assert\All([new Assert\Positive()])]
        public array $participantIds = [],
        /** Création : répétition de la réunion (HEBDOMADAIRE, QUINZAINE, MENSUELLE) sur `occurrences` dates au total. */
        #[Assert\Choice(['HEBDOMADAIRE', 'QUINZAINE', 'MENSUELLE'], message: 'Fréquence inconnue.')]
        public ?string $frequence = null,
        #[Assert\Range(min: 2, max: 52, notInRangeMessage: 'Entre 2 et 52 occurrences.')]
        public ?int $occurrences = null,
        /** Modification d'une réunion d'une série : SEULE (défaut) ou SUIVANTES (les occurrences à venir suivent). */
        #[Assert\Choice(['SEULE', 'SUIVANTES'])]
        public string $portee = 'SEULE',
    ) {
    }

    #[Assert\IsTrue(message: 'La fin de la réunion doit suivre son début.')]
    public function isPeriodeValide(): bool
    {
        return $this->debutAt === null || $this->finAt === null || $this->finAt > $this->debutAt;
    }
}

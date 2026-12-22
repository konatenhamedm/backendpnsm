<?php

namespace App\Personnel\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveStageRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public string $nom = '',
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $prenoms = '',
        #[Assert\Email]
        public ?string $email = null,
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $ecole = '',
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $theme = '',
        #[Assert\Positive]
        public int $uniteId = 0,
        #[Assert\Positive]
        public int $encadrantId = 0,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $debut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $fin = null,
        /** Compte de connexion déjà créé pour le stagiaire (rôle Stagiaire). */
        public ?int $compteId = null,
    ) {
    }

    #[Assert\IsTrue(message: 'La fin du stage doit suivre son début.')]
    public function isPeriodeValide(): bool
    {
        return $this->debut === null || $this->fin === null || $this->fin >= $this->debut;
    }
}

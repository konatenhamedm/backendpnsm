<?php

namespace App\Rapport\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Rapport en brouillon : le type fixe le canevas ; `contenu` donne le texte de chaque rubrique (par code).
 */
final readonly class SaveRapportRequest
{
    /**
     * @param array<string, string> $contenu
     * @param list<int> $sourceIds rapports de pôle repris (synthèses de la Direction)
     */
    public function __construct(
        #[Assert\NotBlank]
        public string $type = '',
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $titre = '',
        #[Assert\NotNull]
        public ?\DateTimeImmutable $periodeDebut = null,
        #[Assert\NotNull]
        public ?\DateTimeImmutable $periodeFin = null,
        public array $contenu = [],
        public ?string $pilier = null,
        #[Assert\Length(max: 160)]
        public ?string $financement = null,
        public array $sourceIds = [],
    ) {
    }

    #[Assert\IsTrue(message: 'La fin de la période doit suivre son début.')]
    public function isPeriodeValide(): bool
    {
        return $this->periodeDebut === null || $this->periodeFin === null || $this->periodeFin >= $this->periodeDebut;
    }
}

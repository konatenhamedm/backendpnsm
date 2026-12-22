<?php

namespace App\Courrier\Application\DTO;

use App\Courrier\Domain\Enum\PrioriteCourrier;
use App\Courrier\Domain\Enum\SourceCourrier;
use App\Courrier\Domain\Enum\TypeCourrier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Enregistrement d'un courrier arrivé. Le scan est obligatoire : on dépose d'abord le fichier (POST /fichiers).
 */
final readonly class EnregistrerCourrierRequest
{
    public function __construct(
        public TypeCourrier $type = TypeCourrier::LETTRE,
        public SourceCourrier $source = SourceCourrier::DEPOT_PHYSIQUE,
        public PrioriteCourrier $priorite = PrioriteCourrier::NORMALE,
        public bool $confidentiel = false,
        #[Assert\NotBlank, Assert\Length(max: 2000)]
        public string $objet = '',
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $expediteur = '',
        #[Assert\Length(max: 100)]
        public ?string $referenceExterne = null,
        #[Assert\LessThanOrEqual('today', message: 'La date d’origine ne peut pas être dans le futur.')]
        public ?\DateTimeImmutable $dateOrigine = null,
        #[Assert\Positive]
        public int $nombrePieces = 1,
        #[Assert\NotBlank(message: 'Le scan du courrier est obligatoire.')]
        public string $fichierId = '',
    ) {
    }
}

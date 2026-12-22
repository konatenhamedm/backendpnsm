<?php

namespace App\Courrier\Application\DTO;

use App\Courrier\Domain\Enum\PrioriteCourrier;
use App\Courrier\Domain\Enum\TypeCourrier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Brouillon d'un courrier départ, éventuellement en réponse à un courrier arrivé.
 */
final readonly class RedigerDepartRequest
{
    /**
     * @param list<string> $destinataires un ou plusieurs : agents ou pôles du système, ou correspondants externes
     */
    public function __construct(
        public TypeCourrier $type = TypeCourrier::LETTRE,
        public PrioriteCourrier $priorite = PrioriteCourrier::NORMALE,
        public bool $confidentiel = false,
        #[Assert\NotBlank, Assert\Length(max: 2000)]
        public string $objet = '',
        #[Assert\Count(min: 1, max: 20, minMessage: 'Indiquez au moins un destinataire.', maxMessage: '20 destinataires au plus.')]
        #[Assert\All([new Assert\NotBlank(), new Assert\Length(max: 255)])]
        public array $destinataires = [],
        public ?string $corps = null,
        public ?int $courrierOrigineId = null,
    ) {
    }
}

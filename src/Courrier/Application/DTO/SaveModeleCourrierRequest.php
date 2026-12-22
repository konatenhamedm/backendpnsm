<?php

namespace App\Courrier\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveModeleCourrierRequest
{
    /**
     * @param list<string> $destinataires
     */
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 120)]
        public string $nom = '',
        #[Assert\Choice(['DEPART', 'ARRIVEE'], message: 'Usage : DEPART ou ARRIVEE.')]
        public string $usage = 'DEPART',
        #[Assert\NotBlank, Assert\Length(max: 30)]
        public string $type = 'LETTRE',
        #[Assert\Choice(['NORMALE', 'URGENTE', 'TRES_URGENTE'])]
        public string $priorite = 'NORMALE',
        public bool $confidentiel = false,
        public ?string $objet = null,
        #[Assert\Length(max: 255)]
        public ?string $correspondant = null,
        #[Assert\All([new Assert\Type('string')])]
        public array $destinataires = [],
        public ?string $corps = null,
        public bool $partage = false,
    ) {
    }
}

<?php

namespace App\Annuaire\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveOrganismeRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 180)]
        public string $nom = '',
        #[Assert\Length(max: 30)]
        public ?string $sigle = null,
        #[Assert\NotBlank, Assert\Length(max: 50)]
        public string $type = '',
        #[Assert\Length(max: 160)]
        public ?string $pointFocal = null,
        #[Assert\Length(max: 160)]
        public ?string $fonction = null,
        #[Assert\Email, Assert\Length(max: 180)]
        public ?string $email = null,
        #[Assert\Length(max: 40)]
        public ?string $telephone = null,
        public ?string $adresse = null,
        public bool $actif = true,
    ) {
    }
}

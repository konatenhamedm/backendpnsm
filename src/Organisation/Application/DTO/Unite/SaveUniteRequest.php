<?php

namespace App\Organisation\Application\DTO\Unite;

use App\Organisation\Domain\Enum\Site;
use App\Organisation\Domain\Enum\UniteType;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveUniteRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 20), Assert\Regex('/^[A-Za-z0-9_-]+$/', message: 'Le code ne peut contenir que des lettres, chiffres, tirets.')]
        public string $code = '',
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $nom = '',
        public UniteType $type = UniteType::POLE_TECHNIQUE,
        public Site $site = Site::SIEGE,
        public ?int $responsableId = null,
    ) {
    }
}

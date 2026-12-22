<?php

namespace App\Courrier\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ImputerRequest
{
    /**
     * @param list<DestinataireRequest> $destinataires
     */
    public function __construct(
        #[Assert\Count(min: 1, minMessage: 'Désignez au moins un destinataire.'), Assert\Valid]
        public array $destinataires = [],
        /** Délai en jours ouvrés ; à défaut, celui du type de courrier. */
        #[Assert\Positive]
        public ?int $delaiJours = null,
        public ?string $instructions = null,
    ) {
    }

    #[Assert\IsTrue(message: 'Un seul destinataire doit être pilote.')]
    public function isPiloteUnique(): bool
    {
        return \count(array_filter($this->destinataires, static fn (DestinataireRequest $d) => $d->pilote)) === 1;
    }
}

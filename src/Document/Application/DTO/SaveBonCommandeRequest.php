<?php

namespace App\Document\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveBonCommandeRequest
{
    /**
     * @param list<LigneBonCommandeRequest> $lignes montants en FCFA
     */
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $fournisseur = '',
        #[Assert\NotBlank, Assert\Length(max: 255)]
        public string $objet = '',
        #[Assert\Count(min: 1, minMessage: 'Ajoutez au moins une ligne.'), Assert\Valid]
        public array $lignes = [],
        #[Assert\Length(max: 200)]
        public ?string $imputation = null,
        public ?\DateTimeImmutable $livraisonAt = null,
    ) {
    }
}

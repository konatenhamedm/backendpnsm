<?php

namespace App\Courrier\Application\DTO;

use App\Courrier\Domain\Enum\PrioriteCourrier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Import d'un message reçu par e-mail ou WhatsApp : son texte devient le scan (PDF) du courrier arrivé,
 * et ses pièces jointes (captures, annexes déjà déposées par POST /fichiers) deviennent les pièces du courrier.
 */
final readonly class ImporterMessageRequest
{
    /**
     * @param list<string> $pieces identifiants de fichiers déjà déposés
     */
    public function __construct(
        #[Assert\Choice(['EMAIL', 'WHATSAPP'], message: 'Canal : EMAIL ou WHATSAPP.')]
        public string $canal = 'EMAIL',
        #[Assert\NotBlank(message: 'L’expéditeur est obligatoire.'), Assert\Length(max: 255)]
        public string $expediteur = '',
        #[Assert\NotBlank(message: 'L’objet est obligatoire.'), Assert\Length(max: 2000)]
        public string $objet = '',
        #[Assert\NotBlank(message: 'Le texte du message est obligatoire.')]
        public string $corps = '',
        public ?\DateTimeImmutable $dateMessage = null,
        #[Assert\Length(max: 255)]
        public ?string $destinataire = null,
        #[Assert\Length(max: 100)]
        public ?string $referenceExterne = null,
        public PrioriteCourrier $priorite = PrioriteCourrier::NORMALE,
        public bool $confidentiel = false,
        #[Assert\All([new Assert\Type('string')]), Assert\Count(max: 15)]
        public array $pieces = [],
    ) {
    }
}

<?php

namespace App\Reunion\Application\DTO;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Signature de présence depuis le téléphone : nom, structure, fonction, contact, signature au doigt (PNG en data URL).
 * Les agents du programme peuvent ajouter leur matricule.
 */
final readonly class EmargerRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 160)]
        public string $nom = '',
        #[Assert\Length(max: 160)]
        public ?string $structure = null,
        #[Assert\Length(max: 160)]
        public ?string $fonction = null,
        #[Assert\Length(max: 160)]
        public ?string $contact = null,
        #[Assert\NotBlank, Assert\Length(max: 300000), Assert\Regex('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', message: 'La signature doit être une image PNG.')]
        public string $signature = '',
        public ?string $matricule = null,
    ) {
    }
}

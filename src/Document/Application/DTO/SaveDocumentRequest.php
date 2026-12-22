<?php

namespace App\Document\Application\DTO;

use App\Document\Domain\Enum\AccesDocument;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SaveDocumentRequest
{
    public function __construct(
        #[Assert\NotBlank, Assert\Length(max: 200)]
        public string $titre = '',
        #[Assert\NotBlank, Assert\Length(max: 50)]
        public string $categorie = '',
        public ?string $description = null,
        public AccesDocument $acces = AccesDocument::TOUS,
        public ?int $uniteId = null,
        /** Onglet « Modèles » plutôt que « Bibliothèque » (création seulement). */
        public bool $modele = false,
        /** Première version : facultative pour un modèle encore à charger. */
        public ?string $fichierId = null,
    ) {
    }

    #[Assert\IsTrue(message: 'Indiquez le pôle autorisé.')]
    public function isPoleCoherent(): bool
    {
        return $this->acces !== AccesDocument::POLE || $this->uniteId !== null;
    }
}

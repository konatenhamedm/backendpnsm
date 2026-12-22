<?php

namespace App\Document\Domain\Entity;

use App\Fichier\Domain\Entity\Fichier;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une version d'un document : les précédentes sont conservées.
 */
#[ORM\Entity]
#[ORM\Table(name: 'document_version')]
#[ORM\HasLifecycleCallbacks]
class DocumentVersion
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'versions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Document $document;

    #[ORM\Column]
    private int $numero;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Fichier $fichier;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $depotePar;

    public function __construct(Document $document, Fichier $fichier, ?string $commentaire, Utilisateur $depotePar)
    {
        $this->document = $document;
        $this->numero = $document->prochainNumero();
        $this->fichier = $fichier;
        $this->commentaire = $commentaire;
        $this->depotePar = $depotePar;
    }

    public function getNumero(): int
    {
        return $this->numero;
    }

    public function getFichier(): Fichier
    {
        return $this->fichier;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function getDepotePar(): ?Utilisateur
    {
        return $this->depotePar;
    }
}

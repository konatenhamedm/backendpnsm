<?php

namespace App\Document\Domain\Entity;

use App\Document\Domain\Enum\AccesDocument;
use App\Organisation\Domain\Entity\Unite;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use App\Shared\Domain\Trait\IsActiveTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Texte de référence ou modèle officiel de la bibliothèque, avec ses versions successives.
 */
#[ORM\Entity]
#[ORM\Table(name: 'document')]
#[ORM\HasLifecycleCallbacks]
class Document
{
    use CommonFieldsTrait;
    use IsActiveTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private string $titre;

    /** Code d'une valeur du référentiel « categorie-document ». */
    #[ORM\Column(length: 50)]
    private string $categorie;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description;

    #[ORM\Column(length: 20, enumType: AccesDocument::class)]
    private AccesDocument $acces;

    /** Pôle concerné quand l'accès est limité à un pôle. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Unite $unite;

    /** Modèle officiel ou canevas de bailleur (onglet « Modèles »). */
    #[ORM\Column]
    private bool $modele;

    /** @var Collection<int, DocumentVersion> */
    #[ORM\OneToMany(targetEntity: DocumentVersion::class, mappedBy: 'document', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['numero' => 'DESC'])]
    private Collection $versions;

    public function __construct(string $titre, string $categorie, ?string $description, AccesDocument $acces, ?Unite $unite, bool $modele)
    {
        $this->titre = $titre;
        $this->categorie = $categorie;
        $this->description = $description;
        $this->acces = $acces;
        $this->unite = $acces === AccesDocument::POLE ? $unite : null;
        $this->modele = $modele;
        $this->versions = new ArrayCollection();
    }

    public function modifier(string $titre, string $categorie, ?string $description, AccesDocument $acces, ?Unite $unite): static
    {
        $this->titre = $titre;
        $this->categorie = $categorie;
        $this->description = $description;
        $this->acces = $acces;
        $this->unite = $acces === AccesDocument::POLE ? $unite : null;

        return $this;
    }

    public function ajouterVersion(DocumentVersion $version): void
    {
        $this->versions->add($version);
    }

    public function prochainNumero(): int
    {
        return $this->versions->isEmpty() ? 1 : $this->versions->first()->getNumero() + 1;
    }

    public function versionCourante(): ?DocumentVersion
    {
        return $this->versions->first() ?: null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getAcces(): AccesDocument
    {
        return $this->acces;
    }

    public function getUnite(): ?Unite
    {
        return $this->unite;
    }

    public function estModele(): bool
    {
        return $this->modele;
    }

    /**
     * @return Collection<int, DocumentVersion>
     */
    public function getVersions(): Collection
    {
        return $this->versions;
    }
}

<?php

namespace App\Courrier\Domain\Entity;

use App\Fichier\Domain\Entity\Fichier;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pièce d'un courrier (annexe, projet, version signée…). Une pièce corrigée n'écrase rien : elle devient une nouvelle version du même libellé.
 */
#[ORM\Entity]
#[ORM\Table(name: 'courrier_piece')]
#[ORM\UniqueConstraint(columns: ['courrier_id', 'libelle', 'version'])]
#[ORM\HasLifecycleCallbacks]
class CourrierPiece
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Courrier $courrier;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Fichier $fichier;

    #[ORM\Column(length: 150)]
    private string $libelle;

    #[ORM\Column]
    private int $version;

    /** Raison de la nouvelle version (vide pour la première). */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $motif;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Utilisateur $auteur;

    public function __construct(Courrier $courrier, Fichier $fichier, string $libelle, int $version, ?string $motif, Utilisateur $auteur)
    {
        $this->courrier = $courrier;
        $this->fichier = $fichier;
        $this->libelle = $libelle;
        $this->version = $version;
        $this->motif = $motif;
        $this->auteur = $auteur;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCourrier(): Courrier
    {
        return $this->courrier;
    }

    public function getFichier(): Fichier
    {
        return $this->fichier;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function getAuteur(): Utilisateur
    {
        return $this->auteur;
    }
}

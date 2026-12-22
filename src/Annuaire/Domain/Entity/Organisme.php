<?php

namespace App\Annuaire\Domain\Entity;

use App\Shared\Domain\Trait\CommonFieldsTrait;
use App\Shared\Domain\Trait\IsActiveTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Organisation de l'annuaire partagé (partenaire, ministère, ONG…) et son point focal.
 * Saisie une fois, proposée partout : courrier, guichet, projets.
 */
#[ORM\Entity]
#[ORM\Table(name: 'annuaire_organisme')]
#[ORM\HasLifecycleCallbacks]
class Organisme
{
    use CommonFieldsTrait;
    use IsActiveTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $nom;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $sigle;

    /** Code d'une valeur du référentiel « type-organisation ». */
    #[ORM\Column(length: 50)]
    private string $type;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $pointFocal;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $fonction;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $telephone;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $adresse;

    public function __construct(string $nom, ?string $sigle, string $type, ?string $pointFocal, ?string $fonction, ?string $email, ?string $telephone, ?string $adresse)
    {
        $this->nom = $nom;
        $this->sigle = $sigle;
        $this->type = $type;
        $this->pointFocal = $pointFocal;
        $this->fonction = $fonction;
        $this->email = $email;
        $this->telephone = $telephone;
        $this->adresse = $adresse;
    }

    public function modifier(string $nom, ?string $sigle, string $type, ?string $pointFocal, ?string $fonction, ?string $email, ?string $telephone, ?string $adresse): static
    {
        $this->nom = $nom;
        $this->sigle = $sigle;
        $this->type = $type;
        $this->pointFocal = $pointFocal;
        $this->fonction = $fonction;
        $this->email = $email;
        $this->telephone = $telephone;
        $this->adresse = $adresse;

        return $this;
    }

    /** Libellé proposé dans les listes de choix : « Nom (SIGLE) ». */
    public function libelle(): string
    {
        return $this->sigle ? sprintf('%s (%s)', $this->nom, $this->sigle) : $this->nom;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getSigle(): ?string
    {
        return $this->sigle;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getPointFocal(): ?string
    {
        return $this->pointFocal;
    }

    public function getFonction(): ?string
    {
        return $this->fonction;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }
}

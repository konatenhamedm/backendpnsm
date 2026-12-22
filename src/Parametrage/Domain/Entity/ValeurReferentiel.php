<?php

namespace App\Parametrage\Domain\Entity;

use App\Parametrage\Domain\Enum\CodeReferentiel;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une valeur d'un référentiel. `meta` porte ses réglages propres (canevas et échéance d'un type de rapport, par exemple).
 */
#[ORM\Entity]
#[ORM\Table(name: 'valeur_referentiel')]
#[ORM\UniqueConstraint(columns: ['referentiel', 'code'])]
class ValeurReferentiel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, enumType: CodeReferentiel::class)]
    private CodeReferentiel $referentiel;

    #[ORM\Column(length: 40)]
    private string $code;

    #[ORM\Column(length: 160)]
    private string $libelle;

    #[ORM\Column]
    private int $ordre;

    #[ORM\Column]
    private bool $actif = true;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $meta;

    /**
     * @param array<string, mixed>|null $meta
     */
    public function __construct(CodeReferentiel $referentiel, string $code, string $libelle, int $ordre, ?array $meta = null)
    {
        $this->referentiel = $referentiel;
        $this->code = $code;
        $this->libelle = $libelle;
        $this->ordre = $ordre;
        $this->meta = $meta;
    }

    /**
     * @param array<string, mixed>|null $meta
     */
    public function modifier(string $libelle, int $ordre, bool $actif, ?array $meta): void
    {
        $this->libelle = $libelle;
        $this->ordre = $ordre;
        $this->actif = $actif;
        $this->meta = $meta;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReferentiel(): CodeReferentiel
    {
        return $this->referentiel;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getOrdre(): int
    {
        return $this->ordre;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    /** @return array<string, mixed>|null */
    public function getMeta(): ?array
    {
        return $this->meta;
    }
}

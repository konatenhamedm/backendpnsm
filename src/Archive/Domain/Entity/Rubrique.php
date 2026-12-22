<?php

namespace App\Archive\Domain\Entity;

use App\Shared\Domain\Trait\CommonFieldsTrait;
use App\Shared\Domain\Trait\IsActiveTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Rubrique du plan de classement (2 Courrier, 2.1 Courrier arrivée…) et sa durée de conservation par défaut.
 * Une rubrique n'est jamais supprimée : elle se désactive.
 */
#[ORM\Entity]
#[ORM\Table(name: 'archive_rubrique')]
#[ORM\HasLifecycleCallbacks]
class Rubrique
{
    use CommonFieldsTrait;
    use IsActiveTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $code;

    #[ORM\Column(length: 200)]
    private string $intitule;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'RESTRICT')]
    private ?Rubrique $parent;

    /** Durée de conservation par défaut, en années (null : à fixer au classement). */
    #[ORM\Column(nullable: true)]
    private ?int $dureeAns;

    public function __construct(string $code, string $intitule, ?Rubrique $parent, ?int $dureeAns)
    {
        $this->code = $code;
        $this->intitule = $intitule;
        $this->parent = $parent;
        $this->dureeAns = $dureeAns;
    }

    public function modifier(string $intitule, ?int $dureeAns, bool $actif): static
    {
        $this->intitule = $intitule;
        $this->dureeAns = $dureeAns;
        $this->setIsActive($actif);

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getIntitule(): string
    {
        return $this->intitule;
    }

    public function getParent(): ?Rubrique
    {
        return $this->parent;
    }

    public function getDureeAns(): ?int
    {
        return $this->dureeAns;
    }
}

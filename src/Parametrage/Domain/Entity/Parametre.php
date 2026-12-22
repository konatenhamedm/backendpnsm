<?php

namespace App\Parametrage\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Réglage de fonctionnement de la plateforme, modifiable sans développement.
 */
#[ORM\Entity]
#[ORM\Table(name: 'parametre')]
class Parametre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    private string $cle;

    #[ORM\Column(type: 'text')]
    private string $valeur;

    #[ORM\Column(length: 255)]
    private string $description;

    public function __construct(string $cle, string $valeur, string $description)
    {
        $this->cle = $cle;
        $this->valeur = $valeur;
        $this->description = $description;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCle(): string
    {
        return $this->cle;
    }

    public function getValeur(): string
    {
        return $this->valeur;
    }

    public function setValeur(string $valeur): static
    {
        $this->valeur = $valeur;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }
}

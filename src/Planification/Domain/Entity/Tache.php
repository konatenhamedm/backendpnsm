<?php

namespace App\Planification\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Réglage d'une tâche : active ou non. Créé à la première lecture (active par défaut).
 */
#[ORM\Entity]
#[ORM\Table(name: 'tache')]
class Tache
{
    #[ORM\Id]
    #[ORM\Column(length: 60)]
    private string $code;

    #[ORM\Column]
    private bool $actif = true;

    public function __construct(string $code)
    {
        $this->code = $code;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function activer(bool $actif): void
    {
        $this->actif = $actif;
    }
}

<?php

namespace App\Fichier\Domain\Entity;

use App\Shared\Domain\Trait\CommonFieldsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Pièce jointe stockée hors du dossier public. Son contenu ne change jamais (empreinte SHA-256).
 */
#[ORM\Entity]
#[ORM\Table(name: 'fichier')]
#[ORM\HasLifecycleCallbacks]
class Fichier
{
    use CommonFieldsTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $nomOriginal;

    #[ORM\Column(length: 100)]
    private string $mime;

    #[ORM\Column]
    private int $taille;

    #[ORM\Column(length: 64)]
    private string $sha256;

    #[ORM\Column(length: 255)]
    private string $chemin;

    public function __construct(string $nomOriginal, string $mime, int $taille, string $sha256, string $chemin)
    {
        $this->nomOriginal = $nomOriginal;
        $this->mime = $mime;
        $this->taille = $taille;
        $this->sha256 = $sha256;
        $this->chemin = $chemin;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomOriginal(): string
    {
        return $this->nomOriginal;
    }

    public function getMime(): string
    {
        return $this->mime;
    }

    public function getTaille(): int
    {
        return $this->taille;
    }

    public function getSha256(): string
    {
        return $this->sha256;
    }

    public function getChemin(): string
    {
        return $this->chemin;
    }
}

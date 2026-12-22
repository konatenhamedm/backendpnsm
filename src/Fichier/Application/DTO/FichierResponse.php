<?php

namespace App\Fichier\Application\DTO;

use App\Fichier\Domain\Entity\Fichier;

final readonly class FichierResponse
{
    public function __construct(public string $id, public string $nom, public string $mime, public int $taille)
    {
    }

    public static function from(Fichier $fichier): self
    {
        return new self((string) $fichier->getUuid(), $fichier->getNomOriginal(), $fichier->getMime(), $fichier->getTaille());
    }
}

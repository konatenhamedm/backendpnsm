<?php

namespace App\Fichier\Infrastructure\Storage;

use App\Fichier\Domain\Repository\FichierStorageInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class LocalFichierStorage implements FichierStorageInterface
{
    public function __construct(#[Autowire('%kernel.project_dir%/var/storage')] private readonly string $racine)
    {
    }

    public function stocker(UploadedFile $fichier, string $chemin): void
    {
        $fichier->move($this->racine . '/' . \dirname($chemin), basename($chemin));
    }

    public function cheminLisible(string $chemin): string
    {
        return $this->racine . '/' . $chemin;
    }
}

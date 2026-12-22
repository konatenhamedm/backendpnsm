<?php

namespace App\Fichier\Domain\Repository;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Où vivent les octets : disque local aujourd'hui, stockage objet demain, sans toucher au reste.
 */
interface FichierStorageInterface
{
    public function stocker(UploadedFile $fichier, string $chemin): void;

    /**
     * Chemin lisible du fichier, pour le servir.
     */
    public function cheminLisible(string $chemin): string;
}

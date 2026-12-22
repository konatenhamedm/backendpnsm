<?php

namespace App\Fichier\Application\Service;

use App\Fichier\Domain\Entity\Fichier;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Fichier\Domain\Repository\FichierStorageInterface;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

/**
 * Valide (type, taille) et range une pièce jointe. 20 Mo au plus : PDF, image ou document Office.
 */
class FichierService
{
    private const TAILLE_MAX = 20 * 1024 * 1024;
    private const TYPES = [
        'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/tiff' => 'tif',
        'application/msword' => 'doc', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    public function __construct(
        private readonly FichierRepositoryInterface $fichiers,
        private readonly FichierStorageInterface $storage,
    ) {
    }

    public function enregistrer(?UploadedFile $envoi): Fichier
    {
        if ($envoi === null || !$envoi->isValid()) {
            throw new DomainException('Aucun fichier valide reçu (champ « fichier »).', 422);
        }
        if ($envoi->getSize() > self::TAILLE_MAX) {
            throw new DomainException('Le fichier dépasse 20 Mo.', 422);
        }
        $extension = self::TYPES[$envoi->getMimeType()] ?? throw new DomainException('Formats acceptés : PDF, images (JPEG, PNG, TIFF), Word, PowerPoint, Excel.', 422);

        $nom = $envoi->getClientOriginalName();
        $mime = (string) $envoi->getMimeType();
        $taille = (int) $envoi->getSize();
        $sha = hash_file('sha256', $envoi->getPathname());
        $chemin = sprintf('%s/%s.%s', date('Y/m'), Uuid::v4(), $extension);

        $this->storage->stocker($envoi, $chemin);
        $fichier = new Fichier($nom, $mime, $taille, (string) $sha, $chemin);
        $this->fichiers->save($fichier);

        return $fichier;
    }

    /**
     * Retrouve une pièce et le chemin de son contenu, pour l'afficher.
     *
     * @return array{0: Fichier, 1: string}
     */
    public function ouvrir(string $uuid): array
    {
        $fichier = $this->fichiers->getByUuid($uuid);

        return [$fichier, $this->storage->cheminLisible($fichier->getChemin())];
    }
}

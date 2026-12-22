<?php

namespace App\Security\Application\UseCase\Auth;

use App\Fichier\Application\Service\FichierService;
use App\Security\Application\DTO\Utilisateur\UtilisateurResponse;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\UtilisateurRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Photo de profil du compte connecté : une image JPEG ou PNG de 3 Mo au plus.
 */
class PhotoProfilUseCase
{
    private const TAILLE_MAX = 3_145_728;

    public function __construct(
        private readonly FichierService $fichiers,
        private readonly UtilisateurRepositoryInterface $utilisateurs,
        private readonly AuditLogger $audit,
    ) {
    }

    public function definir(Utilisateur $utilisateur, ?UploadedFile $envoi): UtilisateurResponse
    {
        \in_array($envoi?->getMimeType(), ['image/jpeg', 'image/png'], true) || throw new DomainException('La photo doit être une image JPEG ou PNG.', 422);
        $envoi->getSize() <= self::TAILLE_MAX || throw new DomainException('La photo dépasse 3 Mo.', 422);

        $utilisateur->definirPhoto($this->fichiers->enregistrer($envoi)->getUuid());
        $this->utilisateurs->save($utilisateur);
        $this->audit->log('utilisateur.photo_modifiee', 'Utilisateur', $utilisateur->getId());

        return UtilisateurResponse::from($utilisateur);
    }

    public function retirer(Utilisateur $utilisateur): UtilisateurResponse
    {
        $utilisateur->definirPhoto(null);
        $this->utilisateurs->save($utilisateur);

        return UtilisateurResponse::from($utilisateur);
    }
}

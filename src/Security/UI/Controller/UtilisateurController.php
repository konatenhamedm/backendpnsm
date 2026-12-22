<?php

namespace App\Security\UI\Controller;

use App\Security\Application\DTO\Utilisateur\CreateUtilisateurRequest;
use App\Security\Application\DTO\Utilisateur\SetRolesRequest;
use App\Security\Application\DTO\Utilisateur\UpdateUtilisateurRequest;
use App\Security\Application\UseCase\Utilisateur\ChangeUtilisateurStatutUseCase;
use App\Security\Application\UseCase\Utilisateur\CreateUtilisateurUseCase;
use App\Security\Application\UseCase\Utilisateur\GetUtilisateurUseCase;
use App\Security\Application\UseCase\Utilisateur\ListUtilisateursUseCase;
use App\Security\Application\UseCase\Utilisateur\SetUtilisateurRolesUseCase;
use App\Security\Application\UseCase\Utilisateur\UpdateUtilisateurUseCase;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Application\Service\PageRequest;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/security/utilisateurs')]
#[OA\Tag(name: 'Comptes')]
class UtilisateurController extends ApiInterface
{
    #[Route('', name: 'api_security_utilisateur_index', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function index(Request $request, ListUtilisateursUseCase $liste): JsonResponse
    {
        return $this->responsePage($liste->execute(PageRequest::fromRequest($request), $request->query->get('q')));
    }

    #[Route('/{id}', name: 'api_security_utilisateur_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function show(int $id, GetUtilisateurUseCase $get): JsonResponse
    {
        return $this->responseData($get->execute($id));
    }

    #[Route('', name: 'api_security_utilisateur_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::CREER)]
    public function create(#[MapRequestPayload] CreateUtilisateurRequest $demande, CreateUtilisateurUseCase $create): JsonResponse
    {
        return $this->responseCreated($create->execute($demande, $this->acteur()));
    }

    #[Route('/{id}', name: 'api_security_utilisateur_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::CREER)]
    public function update(int $id, #[MapRequestPayload] UpdateUtilisateurRequest $demande, UpdateUtilisateurUseCase $update): JsonResponse
    {
        return $this->responseData($update->execute($id, $demande));
    }

    #[Route('/{id}/roles', name: 'api_security_utilisateur_roles', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::CREER)]
    public function roles(int $id, #[MapRequestPayload] SetRolesRequest $demande, SetUtilisateurRolesUseCase $roles): JsonResponse
    {
        return $this->responseData($roles->execute($id, $demande, $this->acteur()));
    }

    /** Envoie à l'agent un lien pour choisir un nouveau mot de passe. */
    #[Route('/{id}/reinitialiser-mot-de-passe', name: 'api_security_utilisateur_reset', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::CREER)]
    public function reinitialiserMotDePasse(int $id, \App\Security\Application\UseCase\Auth\MotDePasseOublieUseCase $use): JsonResponse
    {
        $use->lancerPour($id);

        return $this->responseEmpty();
    }

    #[Route('/{id}/activer', name: 'api_security_utilisateur_activate', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function activer(int $id, ChangeUtilisateurStatutUseCase $statut): JsonResponse
    {
        return $this->responseData($statut->execute($id, true, $this->acteur()));
    }

    #[Route('/{id}/desactiver', name: 'api_security_utilisateur_deactivate', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function desactiver(int $id, ChangeUtilisateurStatutUseCase $statut): JsonResponse
    {
        return $this->responseData($statut->execute($id, false, $this->acteur()));
    }
}

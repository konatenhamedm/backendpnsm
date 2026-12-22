<?php

namespace App\Parametrage\UI\Controller;

use App\Parametrage\Application\DTO\ValeurReferentielRequest;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Entity\ValeurReferentiel;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\UI\Attribute\RequiresPermission;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\UI\Controller\ApiInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Listes de valeurs évolutives (types de réunion, types de rapport, piliers…).
 * Lecture des valeurs actives pour tout compte ; ajout, renommage et désactivation réservés au paramétrage.
 */
#[Route('/referentiels')]
#[OA\Tag(name: 'Référentiels')]
class ReferentielController extends ApiInterface
{
    #[Route('', name: 'api_referentiel_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->responseData(array_map(static fn (CodeReferentiel $r) => ['code' => $r->value, 'libelle' => $r->libelle()], CodeReferentiel::cases()));
    }

    #[Route('/{referentiel}', name: 'api_referentiel_valeurs', methods: ['GET'])]
    public function valeurs(string $referentiel, ReferentielService $service): JsonResponse
    {
        return $this->responseData(array_map($this->vue(...), $service->liste(CodeReferentiel::depuisUrl($referentiel))));
    }

    /** Toutes les valeurs, désactivées comprises. */
    #[Route('/{referentiel}/toutes', name: 'api_referentiel_toutes', methods: ['GET'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::LIRE)]
    public function toutes(string $referentiel, ReferentielService $service): JsonResponse
    {
        return $this->responseData(array_map($this->vue(...), $service->liste(CodeReferentiel::depuisUrl($referentiel), false)));
    }

    #[Route('/{referentiel}', name: 'api_referentiel_create', methods: ['POST'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function create(string $referentiel, #[MapRequestPayload] ValeurReferentielRequest $demande, ReferentielService $service): JsonResponse
    {
        $demande->code !== null || throw new DomainException('Le code est obligatoire.', 422);

        return $this->responseCreated($this->vue($service->creer(CodeReferentiel::depuisUrl($referentiel), $demande->code, $demande->libelle, $demande->ordre, $demande->meta)));
    }

    #[Route('/{referentiel}/{id}', name: 'api_referentiel_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[RequiresPermission(ModuleCode::ADMINISTRATION, PermissionAction::PARAMETRER)]
    public function update(string $referentiel, int $id, #[MapRequestPayload] ValeurReferentielRequest $demande, ReferentielService $service): JsonResponse
    {
        return $this->responseData($this->vue($service->modifier(CodeReferentiel::depuisUrl($referentiel), $id, $demande->libelle, $demande->ordre, $demande->actif, $demande->meta)));
    }

    /**
     * @return array<string, mixed>
     */
    private function vue(ValeurReferentiel $v): array
    {
        return ['id' => $v->getId(), 'code' => $v->getCode(), 'libelle' => $v->getLibelle(), 'ordre' => $v->getOrdre(), 'actif' => $v->isActif(), 'meta' => $v->getMeta()];
    }
}

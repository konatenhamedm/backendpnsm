<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\CourrierDetailResponse;
use App\Courrier\Application\DTO\ImputerRequest;
use App\Courrier\Application\DTO\ReimputerRequest;
use App\Courrier\Application\Service\CourrierActionService;
use App\Courrier\Application\Service\CourrierNotifier;
use App\Courrier\Application\Service\CourrierPresenter;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Entity\Imputation;
use App\Courrier\Domain\Enum\MentionImputation;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Application\Service\AuditLogger;
use App\Security\Application\Service\DelegationService;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Imputation (secrétariat central, Directeur) et réimputation par le pôle pilote, accusé de réception compris.
 */
class ImputerCourrierUseCase
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly UniteRepositoryInterface $unites,
        private readonly AgentRepositoryInterface $agents,
        private readonly VisibiliteService $visibilite,
        private readonly CourrierActionService $actions,
        private readonly PerimetreService $perimetre,
        private readonly DelegationService $delegations,
        private readonly PermissionChecker $permissions,
        private readonly CalendrierService $calendrier,
        private readonly ParametreService $parametres,
        private readonly CourrierNotifier $notifier,
        private readonly CourrierPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function imputer(int $id, ImputerRequest $d, Utilisateur $acteur): CourrierDetailResponse
    {
        $courrier = $this->courriers->getVisible($id, $this->visibilite->pour($acteur));
        $this->actions->executer($courrier, 'imputer', $acteur);

        // Le secrétariat central impute « par délégation du Directeur » ; la mention reste sur la fiche.
        $parDelegation = !$this->delegations->aUnDesRoles($acteur, [RoleCode::DIRECTEUR]);
        foreach ($d->destinataires as $dest) {
            $unite = $dest->uniteId !== null ? $this->unites->getById($dest->uniteId) : null;
            $agent = $dest->agentId !== null ? $this->agents->getById($dest->agentId) : null;
            $courrier->ajouterImputation(new Imputation($courrier, $unite, $agent, $dest->pilote, $dest->mentions, $d->instructions, $acteur, $parDelegation));
        }
        $this->fixerEcheance($courrier, $d->delaiJours ?? $this->parametres->getInt($courrier->getType()->cleDelai()));

        $this->notifier->pourImputation($courrier, $acteur);

        return $this->enregistrer($courrier, 'courrier.imputer', $acteur);
    }

    public function reimputer(int $id, ReimputerRequest $d, Utilisateur $acteur): CourrierDetailResponse
    {
        $courrier = $this->courriers->getVisible($id, $this->visibilite->pour($acteur));
        $pilote = $courrier->getPilote();
        $portee = $this->perimetre->portee($acteur);

        if ($courrier->getSens() !== SensCourrier::ARRIVEE || !\in_array($courrier->getStatut(), [StatutCourrier::IMPUTE, StatutCourrier::EN_TRAITEMENT], true)) {
            throw new DomainException('Ce courrier ne peut pas être réimputé à cette étape.', 409);
        }
        if ($pilote?->getUnite() === null || !$this->actions->estPilote($courrier, $acteur) || !$this->permissions->peut($acteur, ModuleCode::COURRIER, PermissionAction::IMPUTER)) {
            throw new ForbiddenException('Seul le responsable du pôle pilote réimpute à un agent de son pôle.');
        }
        $agent = $this->agents->getById((int) $d->agentId);
        if (!$portee->couvreUnite($agent->getUnite()->getId())) {
            throw new ForbiddenException('Cet agent n\'appartient pas à votre pôle.');
        }

        $pilote->retirerPilotage();
        $courrier->ajouterImputation(new Imputation($courrier, null, $agent, true, [MentionImputation::ATTRIBUTION], $d->instructions, $acteur, false));
        if ($d->delaiJours !== null) {
            $this->fixerEcheance($courrier, $d->delaiJours);
        }

        $this->notifier->pourImputation($courrier, $acteur, true);

        return $this->enregistrer($courrier, 'courrier.reimputer', $acteur);
    }

    /**
     * La décharge numérique remplace la signature du cahier de transmission.
     */
    public function accuserReception(int $id, Utilisateur $acteur): CourrierDetailResponse
    {
        $courrier = $this->courriers->getVisible($id, $this->visibilite->pour($acteur));
        $portee = $this->perimetre->portee($acteur);

        $concernees = $courrier->getImputations()->filter(static fn (Imputation $i) => ($i->getAgent() !== null && $i->getAgent()->getId() === $portee->agentId)
            || ($i->getUnite() !== null && \in_array($i->getUnite()->getId(), $portee->uniteIds, true)));
        if ($concernees->isEmpty()) {
            throw new ForbiddenException('Ce courrier ne vous est pas imputé.');
        }
        foreach ($concernees as $imputation) {
            $imputation->accuserReception();
        }

        return $this->enregistrer($courrier, 'courrier.accuse_reception', $acteur);
    }

    private function fixerEcheance(Courrier $courrier, int $delai): void
    {
        $courrier->fixerEcheance($this->calendrier->ajouterJoursOuvres(new \DateTimeImmutable('today'), $delai), $delai);
    }

    private function enregistrer(Courrier $courrier, string $action, Utilisateur $acteur): CourrierDetailResponse
    {
        $this->courriers->save($courrier);
        $this->audit->log($action, 'Courrier', $courrier->getId(), ['reference' => $courrier->getReference()]);

        return $this->presenter->detail($courrier, $acteur);
    }
}

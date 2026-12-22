<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\CourrierDetailResponse;
use App\Courrier\Application\DTO\ReponseRequest;
use App\Courrier\Application\Service\CourrierActionService;
use App\Courrier\Application\Service\CourrierPresenter;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Lance une action du circuit (transmettre, signer, rejeter, clôturer…) ou enregistre la réponse.
 */
class ActionCourrierUseCase
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly VisibiliteService $visibilite,
        private readonly CourrierActionService $actions,
        private readonly CourrierPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(int $id, string $action, Utilisateur $acteur, ?string $motif): CourrierDetailResponse
    {
        $courrier = $this->courriers->getVisible($id, $this->visibilite->pour($acteur));
        $this->actions->executer($courrier, $action, $acteur, $motif);

        $this->courriers->save($courrier);
        $this->audit->log('courrier.' . $action, 'Courrier', $id, ['reference' => $courrier->getReference(), 'statut' => $courrier->getEtape()]);

        return $this->presenter->detail($courrier, $acteur);
    }

    public function repondre(int $id, ReponseRequest $d, Utilisateur $acteur): CourrierDetailResponse
    {
        $courrier = $this->courriers->getVisible($id, $this->visibilite->pour($acteur));
        if (!$this->actions->peutRedigerLaReponse($courrier, $acteur)) {
            throw new ForbiddenException('Seul le pilote rédige la réponse, pendant le traitement.');
        }

        $courrier->rediger($d->objet, $d->corps);
        $this->courriers->save($courrier);
        $this->audit->log('courrier.reponse_redigee', 'Courrier', $id);

        return $this->presenter->detail($courrier, $acteur);
    }
}

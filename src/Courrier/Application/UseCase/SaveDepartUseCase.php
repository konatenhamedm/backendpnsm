<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\CourrierDetailResponse;
use App\Courrier\Application\DTO\RedigerDepartRequest;
use App\Courrier\Application\Service\CourrierPresenter;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Crée le brouillon d'un courrier départ (id null) ou le modifie tant qu'il est brouillon.
 */
class SaveDepartUseCase
{
    public function __construct(
        private readonly CourrierRepositoryInterface $courriers,
        private readonly AgentRepositoryInterface $agents,
        private readonly NumerotationService $numerotation,
        private readonly VisibiliteService $visibilite,
        private readonly CourrierPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {
    }

    public function execute(?int $id, RedigerDepartRequest $d, Utilisateur $acteur): CourrierDetailResponse
    {
        $origine = $d->courrierOrigineId !== null ? $this->courriers->getVisible($d->courrierOrigineId, $this->visibilite->pour($acteur)) : null;

        if ($id === null) {
            $courrier = Courrier::depart(
                $this->numerotation->prochaine(TypeReference::COURRIER_DEPART),
                $d->type, $d->priorite, $d->confidentiel, $d->objet, $d->destinataires, $d->corps, $origine,
                $acteur, $this->agents->findOneByCompte($acteur)?->getUnite(),
            );
        } else {
            $courrier = $this->courriers->getVisible($id, $this->visibilite->pour($acteur));
            if ($courrier->getSens() !== SensCourrier::DEPART || $courrier->getStatut() !== StatutCourrier::BROUILLON) {
                throw new DomainException('Seul un brouillon de courrier départ se modifie.', 409);
            }
            if ($courrier->getCreateur() !== $acteur) {
                throw new ForbiddenException('Seul le rédacteur modifie son brouillon.');
            }
            $courrier->rediger($d->objet, $d->corps);
        }

        $this->courriers->save($courrier);
        $this->audit->log($id === null ? 'courrier.depart_cree' : 'courrier.depart_modifie', 'Courrier', $courrier->getId(), ['reference' => $courrier->getReference()]);

        return $this->presenter->detail($courrier, $acteur);
    }
}

<?php

namespace App\Reunion\Application\UseCase;

use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Reunion\Application\DTO\ReunionResponse;
use App\Edition\Application\Service\PdfService;
use App\Reunion\Application\Service\ReunionActionService;
use App\Reunion\Application\Service\ReunionPresenter;
use App\Reunion\Application\Service\ReunionVisibiliteService;
use App\Reunion\Domain\Entity\Decision;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Model\FiltreReunion;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Exception\ForbiddenException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Lecture : liste, fiche, suivi des décisions, QR de présence.
 */
class ConsulterReunionsUseCase
{
    public function __construct(
        private readonly ReunionRepositoryInterface $reunions,
        private readonly ReunionVisibiliteService $visibilite,
        private readonly ReunionPresenter $presenter,
        private readonly ReunionActionService $actions,
        private readonly ReferentielService $referentiels,
        private readonly PdfService $pdf,
        #[Autowire('%env(APP_PUBLIC_URL)%')]
        private readonly string $urlPublique,
    ) {
    }

    public function lister(Utilisateur $acteur, PageRequest $pagination, FiltreReunion $filtre): Page
    {
        return Page::fromPaginator(
            $this->reunions->search($filtre, $this->visibilite->pour($acteur), $pagination->offset(), $pagination->limit),
            $pagination->page, $pagination->limit,
            fn (Reunion $r) => ReunionResponse::from($r, $this->referentiels->libelle(CodeReferentiel::TYPE_REUNION, $r->getType())),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function voir(int $id, Utilisateur $acteur): array
    {
        return $this->presenter->detail($this->reunions->getVisible($id, $this->visibilite->pour($acteur)), $acteur);
    }

    /** Onglet « Décisions » : toutes, en_retard, mes_decisions. */
    public function decisions(Utilisateur $acteur, PageRequest $pagination, string $onglet): Page
    {
        $maintenant = new \DateTimeImmutable();

        return Page::fromPaginator(
            $this->reunions->searchDecisions($onglet, $this->visibilite->pour($acteur), $maintenant, $pagination->offset(), $pagination->limit),
            $pagination->page, $pagination->limit, static fn (Decision $d) => ReunionPresenter::decision($d, $maintenant),
        );
    }

    /**
     * @return array{code: string, chemin: string}
     */
    public function qr(int $id, Utilisateur $acteur): array
    {
        $reunion = $this->reunions->getVisible($id, $this->visibilite->pour($acteur));
        $this->actions->peutAfficherQr($reunion, $acteur) || throw new ForbiddenException('Le QR de présence est réservé à l\'organisateur et à la Direction.');

        $chemin = '/presence/' . $reunion->getCodePresence();

        return ['code' => $reunion->getCodePresence(), 'chemin' => $chemin, 'url' => rtrim($this->urlPublique, '/') . $chemin, 'qr' => $this->pdf->qr(rtrim($this->urlPublique, '/') . $chemin, 360)];
    }
}

<?php

namespace App\Reunion\Application\UseCase;

use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Reunion\Application\DTO\SaveReunionRequest;
use App\Reunion\Application\Service\ReunionPresenter;
use App\Reunion\Application\Service\ReunionVisibiliteService;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;
use App\Reunion\Application\Service\ReunionActionService;
use App\Reunion\Application\Service\ReunionNotifier;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Planifie une réunion (id null) ou la modifie tant qu'elle n'est pas ouverte (les participants d'une réunion convoquée sont prévenus). Le pôle est celui de l'organisateur.
 */
class SaveReunionUseCase
{
    public function __construct(
        private readonly ReunionRepositoryInterface $reunions,
        private readonly AgentRepositoryInterface $agents,
        private readonly NumerotationService $numerotation,
        private readonly ReferentielService $referentiels,
        private readonly ReunionVisibiliteService $visibilite,
        private readonly ReunionPresenter $presenter,
        private readonly ReunionActionService $actions,
        private readonly ReunionNotifier $notifier,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(?int $id, SaveReunionRequest $d, Utilisateur $acteur): array
    {
        $id !== null || $this->referentiels->exiger(CodeReferentiel::TYPE_REUNION, $d->type);
        $agents = array_map($this->agents->getById(...), array_values(array_unique($d->participantIds)));

        if ($id === null) {
            $unite = $this->agents->findOneByCompte($acteur)?->getUnite()
                ?? throw new DomainException('Votre compte n\'est rattaché à aucun dossier agent : impossible d\'organiser une réunion.', 422);
            $d->pilier === null || $this->referentiels->exiger(CodeReferentiel::PILIER_STRATEGIQUE, $d->pilier);
            $reunion = $this->planifier($d, $unite, $acteur, $agents);
            $this->audit->log('reunion.planifiee', 'Reunion', $reunion->getId(), ['reference' => $reunion->getReference(), 'serie' => $reunion->getSerie()]);

            return $this->presenter->detail($reunion, $acteur);
        }

        $reunion = $this->reunions->getVisible($id, $this->visibilite->pour($acteur));
        $this->actions->estOrganisateur($reunion, $acteur) || $this->actions->peutModifier($reunion, $acteur) || throw new ForbiddenException('Seuls l\'organisateur et la Direction modifient une réunion.');
        $this->modifiable($reunion);
        $d->pilier === null || $d->pilier === $reunion->getPilier() || $this->referentiels->exiger(CodeReferentiel::PILIER_STRATEGIQUE, $d->pilier);
        $reunion->getType() === $d->type || $this->referentiels->exiger(CodeReferentiel::TYPE_REUNION, $d->type);

        $decalage = $d->debutAt->getTimestamp() - $reunion->getDebutAt()->getTimestamp();
        $duree = $d->finAt->getTimestamp() - $d->debutAt->getTimestamp();
        $this->appliquer($reunion, $d, $d->debutAt, $d->finAt, $agents);
        $suivantes = $d->frequence === null ? [] : $this->etendreEnSerie($reunion, $d, $agents);
        if ($d->frequence === null && $d->portee === 'SUIVANTES' && $reunion->getSerie() !== null) {
            foreach ($this->reunions->findBySerie($reunion->getSerie()) as $o) {
                if ($o->getSerieRang() > $reunion->getSerieRang() && \in_array($o->getStatut(), [StatutReunion::PLANIFIEE, StatutReunion::CONVOQUEE], true)) {
                    $debut = $o->getDebutAt()->modify(sprintf('%+d seconds', $decalage));
                    $this->appliquer($o, $d, $debut, $debut->modify(sprintf('+%d seconds', $duree)), $agents);
                    $suivantes[] = $o;
                }
            }
        }

        foreach ([$reunion, ...$suivantes] as $r) {
            $r->getStatut() !== StatutReunion::CONVOQUEE || $this->notifier->pourEtape($r, 'modifier', $acteur, null);
            $this->reunions->save($r);
        }
        $this->audit->log('reunion.modifiee', 'Reunion', $reunion->getId(), ['reference' => $reunion->getReference(), 'occurrencesSuivantes' => \count($suivantes)]);

        return $this->presenter->detail($reunion, $acteur);
    }

    /**
     * Transforme une réunion isolée en série : elle devient la première occurrence, les suivantes sont créées (même organisateur, mêmes convoqués).
     *
     * @param list<\App\Organisation\Domain\Entity\Agent> $agents
     *
     * @return list<Reunion> les occurrences créées
     */
    private function etendreEnSerie(Reunion $reunion, SaveReunionRequest $d, array $agents): array
    {
        $reunion->getSerie() === null || throw new DomainException('Cette réunion fait déjà partie d\'une série : modifiez-la avec « celle-ci et les suivantes ».', 409);
        $dates = $this->dates($d);
        $serie = (string) \Symfony\Component\Uid\Uuid::v4();
        $duree = $d->finAt->getTimestamp() - $d->debutAt->getTimestamp();
        $reunion->rattacherSerie($serie, 1);
        $creees = [];
        foreach (\array_slice($dates, 1, null, true) as $rang => $debut) {
            $suivante = new Reunion($this->numerotation->prochaine(TypeReference::REUNION), $reunion->getUnite(), $reunion->getOrganisateur());
            $this->appliquer($suivante, $d, $debut, $debut->modify(sprintf('+%d seconds', $duree)), $agents);
            $suivante->rattacherSerie($serie, $rang + 1);
            $this->reunions->save($suivante);
            $creees[] = $suivante;
        }

        return $creees;
    }

    /**
     * Crée la réunion, et ses occurrences si une fréquence est demandée (même organisateur, mêmes convoqués).
     *
     * @param list<\App\Organisation\Domain\Entity\Agent> $agents
     */
    private function planifier(SaveReunionRequest $d, \App\Organisation\Domain\Entity\Unite $unite, Utilisateur $acteur, array $agents): Reunion
    {
        $dates = $this->dates($d);
        $serie = \count($dates) > 1 ? (string) \Symfony\Component\Uid\Uuid::v4() : null;
        $duree = $d->finAt->getTimestamp() - $d->debutAt->getTimestamp();
        $premiere = null;
        foreach ($dates as $rang => $debut) {
            $reunion = new Reunion($this->numerotation->prochaine(TypeReference::REUNION), $unite, $acteur);
            $this->appliquer($reunion, $d, $debut, $debut->modify(sprintf('+%d seconds', $duree)), $agents);
            $serie === null || $reunion->rattacherSerie($serie, $rang + 1);
            $this->reunions->save($reunion);
            $premiere ??= $reunion;
        }

        return $premiere;
    }

    /**
     * @return list<\DateTimeImmutable>
     */
    private function dates(SaveReunionRequest $d): array
    {
        if ($d->frequence === null) {
            return [$d->debutAt];
        }
        $n = $d->occurrences ?? throw new DomainException('Indiquez le nombre d\'occurrences de la réunion récurrente.', 422);
        $dates = [];
        for ($i = 0; $i < $n; ++$i) {
            $dates[] = match ($d->frequence) {
                'HEBDOMADAIRE' => $d->debutAt->modify(sprintf('+%d weeks', $i)),
                'QUINZAINE' => $d->debutAt->modify(sprintf('+%d weeks', 2 * $i)),
                default => $this->moisSuivant($d->debutAt, $i),
            };
        }

        return $dates;
    }

    /** Même jour du mois, ou le dernier jour du mois s'il n'existe pas (31 → 30, 28…). */
    private function moisSuivant(\DateTimeImmutable $debut, int $n): \DateTimeImmutable
    {
        $premier = $debut->modify('first day of this month')->modify(sprintf('+%d months', $n));

        return $premier->setDate((int) $premier->format('Y'), (int) $premier->format('n'), min((int) $debut->format('j'), (int) $premier->format('t')));
    }

    /**
     * @param list<\App\Organisation\Domain\Entity\Agent> $agents
     */
    private function appliquer(Reunion $r, SaveReunionRequest $d, \DateTimeImmutable $debut, \DateTimeImmutable $fin, array $agents): void
    {
        $r->decrire($d->type, $d->titre, $d->lieu, $debut, $fin, $d->ordreDuJour, $d->pilier ?: null);
        $r->convier($agents);
    }

    private function modifiable(Reunion $r): void
    {
        \in_array($r->getStatut(), [StatutReunion::PLANIFIEE, StatutReunion::CONVOQUEE], true) || throw new DomainException('Une réunion ouverte ou terminée ne se modifie plus.', 409);
    }
}

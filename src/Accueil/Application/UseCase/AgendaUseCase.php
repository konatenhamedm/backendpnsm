<?php

namespace App\Accueil\Application\UseCase;

use App\Accueil\Application\DTO\EvenementAgendaResponse;
use App\Accueil\Application\DTO\ReporterRendezVousRequest;
use App\Accueil\Application\DTO\SaveRendezVousRequest;
use App\Accueil\Domain\Entity\RendezVous;
use App\Accueil\Domain\Enum\StatutRendezVous;
use App\Accueil\Domain\Repository\RendezVousRepositoryInterface;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Domain\Exception\DomainException;

/**
 * Agenda du Directeur et des agents : rendez-vous saisis ou demandés par le guichet,
 * réunions convoquées incluses automatiquement.
 */
class AgendaUseCase
{
    public function __construct(
        private readonly RendezVousRepositoryInterface $rendezVous,
        private readonly ReunionRepositoryInterface $reunions,
        private readonly AgentRepositoryInterface $agents,
        private readonly DestinatairesService $destinataires,
        private readonly Notifier $notifier,
    ) {
    }

    /**
     * @param string $vue directeur | moi | tous
     *
     * @return list<EvenementAgendaResponse>
     */
    public function lister(string $vue, \DateTimeImmutable $debut, \DateTimeImmutable $fin, Utilisateur $acteur): array
    {
        $agent = match ($vue) {
            'directeur' => $this->agentDuDirecteur(),
            'moi' => $this->agents->findOneByCompte($acteur) ?? throw new DomainException('Aucun dossier agent n\'est lié à votre compte.', 422),
            'tous' => null,
            default => throw new DomainException('Vue inconnue : directeur, moi ou tous.', 422),
        };
        $agentIds = $vue === 'tous' ? null : ($agent === null ? [] : [$agent->getId()]);

        $evenements = array_map(fn (RendezVous $r) => EvenementAgendaResponse::rendezVous($r, $this->actions($r)), $this->rendezVous->entre($debut, $fin, $agentIds));
        foreach ($this->reunions->findConvoqueesEntre($debut, $fin) as $reunion) {
            $concerne = $agent === null || $reunion->getOrganisateur()->getId() === $agent->getCompte()?->getId()
                || $reunion->getParticipants()->exists(static fn ($k, $p) => $p->getAgent()->getId() === $agent->getId());
            $concerne && $evenements[] = EvenementAgendaResponse::reunion($reunion);
        }
        usort($evenements, static fn ($a, $b) => $a->debut <=> $b->debut);

        return $evenements;
    }

    /**
     * @return list<EvenementAgendaResponse>
     */
    public function demandes(): array
    {
        return array_map(fn (RendezVous $r) => EvenementAgendaResponse::rendezVous($r, $this->actions($r)), $this->rendezVous->demandes());
    }

    public function creer(SaveRendezVousRequest $d): EvenementAgendaResponse
    {
        $agent = $d->agentId === null ? $this->agentDuDirecteur() : $this->agents->getById($d->agentId);
        $this->verifierPeriode($d->debut, $d->fin);
        $this->verifierLibre($agent, $d->debut, $d->fin, null);

        $rdv = new RendezVous($d->titre, $d->motif ?: null, $d->lieu ?: null, $agent, null, $d->debut, $d->fin, StatutRendezVous::CONFIRME);
        $this->rendezVous->save($rdv);

        return EvenementAgendaResponse::rendezVous($rdv, $this->actions($rdv));
    }

    public function modifier(int $id, SaveRendezVousRequest $d): EvenementAgendaResponse
    {
        $rdv = $this->rendezVous->getById($id);
        $this->verifierPeriode($d->debut, $d->fin);
        $this->verifierLibre($rdv->getAgent(), $d->debut, $d->fin, $rdv->getId());
        $rdv->modifier($d->titre, $d->motif ?: null, $d->lieu ?: null, $d->debut, $d->fin);
        $this->rendezVous->save($rdv);

        return EvenementAgendaResponse::rendezVous($rdv, $this->actions($rdv));
    }

    public function confirmer(int $id): EvenementAgendaResponse
    {
        $rdv = $this->rendezVous->getById($id);
        $rdv->confirmer();
        $this->rendezVous->save($rdv);

        return EvenementAgendaResponse::rendezVous($rdv, $this->actions($rdv));
    }

    public function reporter(int $id, ReporterRendezVousRequest $d): EvenementAgendaResponse
    {
        $rdv = $this->rendezVous->getById($id);
        $this->verifierPeriode($d->debut, $d->fin);
        $this->verifierLibre($rdv->getAgent(), $d->debut, $d->fin, $rdv->getId());
        $rdv->reporter($d->debut, $d->fin);
        $this->rendezVous->save($rdv);

        return EvenementAgendaResponse::rendezVous($rdv, $this->actions($rdv));
    }

    public function cloturer(int $id, bool $honore): EvenementAgendaResponse
    {
        $rdv = $this->rendezVous->getById($id);
        $rdv->cloturer($honore);
        $this->rendezVous->save($rdv);

        return EvenementAgendaResponse::rendezVous($rdv, []);
    }

    public function annuler(int $id): EvenementAgendaResponse
    {
        $rdv = $this->rendezVous->getById($id);
        $rdv->annuler();
        $this->rendezVous->save($rdv);

        return EvenementAgendaResponse::rendezVous($rdv, []);
    }

    /** Avertit le secrétariat central d'une nouvelle demande de rendez-vous venue du guichet. */
    public function notifierDemande(RendezVous $rdv): void
    {
        $this->notifier->envoyer($this->destinataires->pourRoles([RoleCode::SECR_CENTRAL]), RubriqueNotification::COURRIER, 'Nouvelle demande de rendez-vous', sprintf('%s demande un rendez-vous le %s.', $rdv->getDemandeur()['nom'] ?? 'Un demandeur', $rdv->getDebutAt()->format('d/m/Y à H:i')), '/accueil');
        $this->notifier->flush();
    }

    public function agentDuDirecteur(): ?Agent
    {
        foreach ($this->destinataires->pourRoles([RoleCode::DIRECTEUR]) as $compte) {
            if ($agent = $this->agents->findOneByCompte($compte)) {
                return $agent;
            }
        }

        return null;
    }

    private function verifierPeriode(?\DateTimeImmutable $debut, ?\DateTimeImmutable $fin): void
    {
        $debut < $fin || throw new DomainException('La fin doit être postérieure au début.', 422);
    }

    private function verifierLibre(?Agent $agent, \DateTimeImmutable $debut, \DateTimeImmutable $fin, ?int $sauf): void
    {
        $pris = array_filter($this->rendezVous->entre($debut, $fin, $agent === null ? null : [$agent->getId()]), static fn (RendezVous $r) => $r->getId() !== $sauf && $r->getStatut() !== StatutRendezVous::DEMANDE);
        $pris === [] || throw new DomainException('Ce créneau est déjà occupé dans l\'agenda.', 409);
    }

    /**
     * @return list<string>
     */
    private function actions(RendezVous $r): array
    {
        return match ($r->getStatut()) {
            StatutRendezVous::DEMANDE => ['confirmer', 'reporter', 'annuler'],
            StatutRendezVous::CONFIRME, StatutRendezVous::REPORTE => ['reporter', 'honorer', 'non-honore', 'annuler'],
            StatutRendezVous::ANNULE, StatutRendezVous::HONORE, StatutRendezVous::NON_HONORE => [],
        };
    }
}

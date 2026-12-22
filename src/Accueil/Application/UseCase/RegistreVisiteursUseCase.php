<?php

namespace App\Accueil\Application\UseCase;

use App\Accueil\Application\DTO\AnnoncerVisiteurRequest;
use App\Accueil\Application\DTO\ReponseVisiteurRequest;
use App\Accueil\Application\DTO\VisiteurResponse;
use App\Accueil\Domain\Entity\Visiteur;
use App\Accueil\Domain\Enum\ReponseVisiteur;
use App\Accueil\Domain\Repository\VisiteurRepositoryInterface;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Security\Domain\Enum\ModuleCode;
use App\Security\Domain\Enum\PermissionAction;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;
use App\Shared\Domain\Exception\ForbiddenException;

/**
 * Registre des visiteurs : annonce à la personne visée, sa réponse, le départ et les indicateurs.
 */
class RegistreVisiteursUseCase
{
    public function __construct(
        private readonly VisiteurRepositoryInterface $visiteurs,
        private readonly AgentRepositoryInterface $agents,
        private readonly PermissionChecker $permissions,
        private readonly Notifier $notifier,
        private readonly DestinatairesService $destinataires,
    ) {
    }

    public function lister(PageRequest $p, string $onglet, ?string $terme, ?\DateTimeImmutable $du, ?\DateTimeImmutable $au): Page
    {
        return Page::fromPaginator($this->visiteurs->search($onglet, $terme, $du, $au, $p->offset(), $p->limit), $p->page, $p->limit, VisiteurResponse::from(...));
    }

    public function annoncer(AnnoncerVisiteurRequest $d, Utilisateur $acteur): VisiteurResponse
    {
        $cible = $this->agents->getById($d->personneViseeId);
        $visiteur = new Visiteur($d->nom, $d->organisation ?: null, $d->telephone ?: null, $d->pieceIdentite ?: null, $d->motif, $cible, $acteur);
        $this->visiteurs->save($visiteur);

        $de = $d->organisation ? sprintf('%s (%s)', $d->nom, $d->organisation) : $d->nom;
        if ($cible->getCompte() !== null) {
            $this->notifier->envoyer([$cible->getCompte()], RubriqueNotification::COURRIER, 'Visiteur à l\'accueil', sprintf('%s demande à vous voir : %s. Répondez : faire monter, patienter ou reporter.', $de, $d->motif), '/accueil', true);
        }
        $this->notifier->envoyer($this->destinataires->pourRoles([RoleCode::SECR_CENTRAL]), RubriqueNotification::COURRIER, 'Visiteur à l\'accueil', sprintf('%s demande à voir %s : %s.', $de, $cible->getPrenoms() . ' ' . $cible->getNom(), $d->motif), '/accueil', true, array_filter([$cible->getCompte()]));
        $this->notifier->flush();

        return VisiteurResponse::from($visiteur);
    }

    /** La personne visée répond ; le secrétariat (permission V) peut le faire pour elle. */
    public function repondre(int $id, ReponseVisiteurRequest $d, Utilisateur $acteur): VisiteurResponse
    {
        $visiteur = $this->visiteurs->getById($id);
        $estVisee = $visiteur->getPersonneVisee()->getCompte()?->getId() === $acteur->getId();
        $estVisee || $this->permissions->peut($acteur, ModuleCode::ACCUEIL, PermissionAction::VALIDER) || throw new ForbiddenException();

        $visiteur->repondre($d->reponse);
        $this->visiteurs->save($visiteur);

        $texte = match ($d->reponse) {
            ReponseVisiteur::A_FAIRE_MONTER => 'à faire monter',
            ReponseVisiteur::REPORTER => 'à inviter à reporter sa visite',
            default => 'à faire patienter',
        };
        $this->notifier->envoyer([$visiteur->getAnnoncePar()], RubriqueNotification::COURRIER, 'Réponse pour un visiteur', sprintf('%s : %s.', $visiteur->getNom(), $texte), '/accueil', true);
        $this->notifier->flush();

        return VisiteurResponse::from($visiteur);
    }

    public function noterDepart(int $id): VisiteurResponse
    {
        $visiteur = $this->visiteurs->getById($id);
        $visiteur->noterDepart();
        $this->visiteurs->save($visiteur);

        return VisiteurResponse::from($visiteur);
    }

    /**
     * Fréquentation sur une période : par service visé, par jour, temps d'attente et durée de visite moyens.
     *
     * @return array<string, mixed>
     */
    public function statistiques(\DateTimeImmutable $du, \DateTimeImmutable $au): array
    {
        $visiteurs = $this->visiteurs->search('registre', null, $du, $au, 0, 5000);
        $parService = $parJour = $parMotif = [];
        $attentes = $durees = [];
        foreach ($visiteurs as $v) {
            $service = $v->getPersonneVisee()->getUnite()->getNom();
            $parService[$service] = ($parService[$service] ?? 0) + 1;
            $jour = $v->getArriveeAt()->format('Y-m-d');
            $parJour[$jour] = ($parJour[$jour] ?? 0) + 1;
            $motif = mb_strtolower(mb_substr(trim($v->getMotif()), 0, 60));
            $parMotif[$motif] = ($parMotif[$motif] ?? 0) + 1;
            $v->getRepondueAt() === null || $attentes[] = ($v->getRepondueAt()->getTimestamp() - $v->getArriveeAt()->getTimestamp()) / 60;
            $v->getDepartAt() === null || $durees[] = ($v->getDepartAt()->getTimestamp() - $v->getArriveeAt()->getTimestamp()) / 60;
        }
        $liste = static function (array $a): array {
            arsort($a);

            return array_map(static fn ($k, $n) => ['libelle' => (string) $k, 'nombre' => $n], array_keys($a), $a);
        };
        ksort($parJour);

        return [
            'total' => array_sum($parService),
            'parService' => $liste($parService),
            'parMotif' => \array_slice($liste($parMotif), 0, 10),
            'parJour' => array_map(static fn ($j, $n) => ['jour' => $j, 'nombre' => $n], array_keys($parJour), $parJour),
            'attenteMoyenneMinutes' => $attentes === [] ? null : (int) round(array_sum($attentes) / \count($attentes)),
            'dureeMoyenneMinutes' => $durees === [] ? null : (int) round(array_sum($durees) / \count($durees)),
        ];
    }

    /**
     * @return array{visiteursDuJour: int, enAttente: int, presents: int, dureeMoyenneMinutes: ?int}
     */
    public function indicateurs(): array
    {
        $jour = $this->visiteurs->duJour(new \DateTimeImmutable());
        $partis = array_filter($jour, static fn (Visiteur $v) => !$v->estPresent());
        $durees = array_map(static fn (Visiteur $v) => ($v->getDepartAt()->getTimestamp() - $v->getArriveeAt()->getTimestamp()) / 60, $partis);

        return [
            'visiteursDuJour' => \count($jour),
            'enAttente' => \count(array_filter($jour, static fn (Visiteur $v) => $v->estPresent() && $v->getReponse() === ReponseVisiteur::EN_ATTENTE)),
            'presents' => \count(array_filter($jour, static fn (Visiteur $v) => $v->estPresent())),
            'dureeMoyenneMinutes' => $durees === [] ? null : (int) round(array_sum($durees) / \count($durees)),
        ];
    }
}

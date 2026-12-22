<?php

namespace App\Guichet\Application\UseCase;

use App\Accueil\Domain\Entity\RendezVous;
use App\Accueil\Domain\Enum\StatutRendezVous;
use App\Accueil\Domain\Repository\RendezVousRepositoryInterface;
use App\Guichet\Application\DTO\DemandeResponse;
use App\Guichet\Application\DTO\ProposerRdvRequest;
use App\Guichet\Application\DTO\QualifierDemandeRequest;
use App\Guichet\Application\DTO\ReponseDemandeRequest;
use App\Guichet\Application\Service\GuichetMailer;
use App\Guichet\Application\DTO\EchangeRequest;
use App\Guichet\Domain\Entity\Demande;
use App\Guichet\Domain\Entity\Echange;
use App\Guichet\Domain\Enum\AuteurEchange;
use App\Guichet\Domain\Repository\EchangeRepositoryInterface;
use App\Guichet\Domain\Enum\StatutDemande;
use App\Guichet\Domain\Repository\DemandeRepositoryInterface;
use App\Parametrage\Application\Service\CalendrierService;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Security\Application\Service\AuditLogger;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Application\Service\Page;
use App\Shared\Application\Service\PageRequest;

/**
 * Côté secrétariat : liste des demandes du guichet, qualification, rendez-vous, réponse publiée.
 */
class GestionDemandesUseCase
{
    public function __construct(
        private readonly DemandeRepositoryInterface $demandes,
        private readonly EchangeRepositoryInterface $echanges,
        private readonly RendezVousRepositoryInterface $rendezVous,
        private readonly ReferentielService $referentiels,
        private readonly CalendrierService $calendrier,
        private readonly ParametreService $parametres,
        private readonly GuichetMailer $mailer,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * @param bool $enRetard demandes jamais prises en charge au-delà du délai (jours ouvrés)
     */
    public function lister(PageRequest $p, ?string $statut, ?string $type, ?string $qualification, bool $aQualifier, bool $messageNonLu, bool $enRetard, ?string $terme): Page
    {
        $avant = $enRetard ? $this->limiteRetard() : null;

        return Page::fromPaginator($this->demandes->search($statut, $type, $qualification, $aQualifier, $messageNonLu, $avant, $terme, $p->offset(), $p->limit), $p->page, $p->limit, $this->reponse(...));
    }

    public function get(int $id): DemandeResponse
    {
        return $this->reponse($this->demandes->getById($id));
    }

    public function qualifier(int $id, QualifierDemandeRequest $d): DemandeResponse
    {
        $demande = $this->demandes->getById($id);
        $this->referentiels->exiger(CodeReferentiel::QUALIFICATION_DEMANDE, $d->qualification);
        $demande->qualifier($d->qualification);

        return $this->enregistrer($demande, 'guichet.qualifiee');
    }

    public function proposerRendezVous(int $id, ProposerRdvRequest $d): DemandeResponse
    {
        $demande = $this->demandes->getById($id);
        $d->debut < $d->fin || throw new DomainException('La fin doit être postérieure au début.', 422);
        $rdv = new RendezVous(sprintf('Rendez-vous — %s', $demande->getNom()), $demande->getObjet(), $d->lieu ?: null, null, null, $d->debut, $d->fin, StatutRendezVous::CONFIRME, [
            'nom' => $demande->getNom(), 'organisation' => $demande->getOrganisation(), 'email' => $demande->getEmail(), 'telephone' => $demande->getTelephone(),
        ]);
        $this->rendezVous->save($rdv);
        $demande->proposerRendezVous($rdv);
        $this->mailer->envoyer($demande->getEmail(), 'Rendez-vous proposé — ' . $demande->getReference(), sprintf('Un rendez-vous vous est proposé le %s%s.', $d->debut->format('d/m/Y à H:i'), $d->lieu ? ' — ' . $d->lieu : ''));

        return $this->enregistrer($demande, 'guichet.rdv_propose');
    }

    public function repondre(int $id, ReponseDemandeRequest $d): DemandeResponse
    {
        $demande = $this->demandes->getById($id);
        $demande->repondre($d->reponse);
        $this->mailer->envoyer($demande->getEmail(), 'Réponse à votre demande ' . $demande->getReference(), $d->reponse);

        return $this->enregistrer($demande, 'guichet.repondue');
    }

    /**
     * @return list<array{id: int, auteur: string, agent: ?string, contenu: string, at: string}>
     */
    public function echanges(int $id): array
    {
        $demande = $this->demandes->getById($id);
        if ($demande->aMessageNonLu()) {
            $demande->marquerLu();
            $this->demandes->save($demande);
        }

        return $this->liste($demande);
    }

    /**
     * Message du secrétariat au demandeur : visible dans son suivi et envoyé par e-mail.
     *
     * @return list<array{id: int, auteur: string, agent: ?string, contenu: string, at: string}>
     */
    public function ecrire(int $id, EchangeRequest $d, string $agent): array
    {
        $demande = $this->demandes->getById($id);
        $demande->peutEchanger() || throw new DomainException('Cette demande est clôturée.', 409);
        $demande->marquerLu();
        $this->demandes->save($demande);
        $this->echanges->save(new Echange($demande, AuteurEchange::AGENT, trim($d->message), $agent));
        $this->mailer->envoyer($demande->getEmail(), 'Message du PNSM — ' . $demande->getReference(), trim($d->message) . "\n\nVous pouvez répondre depuis le suivi de votre demande sur le guichet, avec la référence " . $demande->getReference() . '.');
        $this->audit->log('guichet.message', 'Demande', $demande->getId(), ['reference' => $demande->getReference()]);

        return $this->liste($demande);
    }

    private function liste(Demande $demande): array
    {
        return array_map(static fn (Echange $e) => ['id' => $e->getId(), 'auteur' => $e->getAuteur()->value, 'agent' => $e->getAgent(), 'contenu' => $e->getContenu(), 'at' => $e->getCreatedAt()->format(\DATE_ATOM)], $this->echanges->findByDemande($demande));
    }

    public function cloturer(int $id): DemandeResponse
    {
        $demande = $this->demandes->getById($id);
        $demande->cloturer();

        return $this->enregistrer($demande, 'guichet.cloturee');
    }

    private function enregistrer(Demande $demande, string $evenement): DemandeResponse
    {
        $this->demandes->save($demande);
        $this->audit->log($evenement, 'Demande', $demande->getId(), ['reference' => $demande->getReference()]);

        return $this->reponse($demande);
    }

    private function limiteRetard(): \DateTimeImmutable
    {
        $delai = $this->parametres->getInt(ParametreCle::DELAI_ACCUSE_GUICHET);
        $date = new \DateTimeImmutable();
        for ($i = 0; $i < $delai;) {
            $date = $date->modify('-1 day');
            $this->calendrier->estJourOuvre($date) && ++$i;
        }

        return $date;
    }

    private function reponse(Demande $d): DemandeResponse
    {
        $type = CodeReferentiel::TYPE_DEMANDE_GUICHET;
        $defs = array_column($this->referentiels->valeur($type, $d->getType())?->getMeta()['champs'] ?? [], 'libelle', 'code');
        $champs = array_map(static fn ($code, $valeur) => ['libelle' => $defs[$code] ?? $code, 'valeur' => $valeur], array_keys($d->getChamps()), $d->getChamps());
        $enRetard = $d->getStatut() === StatutDemande::RECUE && $d->getCreatedAt() < $this->limiteRetard();
        $actions = $d->getStatut()->estClose() ? [] : array_values(array_filter(['qualifier', 'proposer-rdv', 'repondre', 'cloturer']));

        return DemandeResponse::from($d, $this->referentiels->libelle($type, $d->getType()), $this->referentiels->libelle(CodeReferentiel::QUALIFICATION_DEMANDE, $d->getQualification()), $champs, $enRetard, $actions);
    }
}

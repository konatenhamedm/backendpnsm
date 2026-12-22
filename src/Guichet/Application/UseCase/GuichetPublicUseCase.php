<?php

namespace App\Guichet\Application\UseCase;

use App\Accueil\Application\UseCase\AgendaUseCase;
use App\Accueil\Domain\Entity\RendezVous;
use App\Accueil\Domain\Enum\StatutRendezVous;
use App\Accueil\Domain\Repository\RendezVousRepositoryInterface;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\PrioriteCourrier;
use App\Courrier\Domain\Enum\SourceCourrier;
use App\Courrier\Domain\Enum\TypeCourrier;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Annuaire\Domain\Entity\Organisme;
use App\Annuaire\Domain\Repository\OrganismeRepositoryInterface;
use App\Fichier\Application\Service\FichierService;
use App\Guichet\Application\DTO\DemandeRdvPublicRequest;
use App\Guichet\Application\Service\CaptchaService;
use App\Guichet\Application\Service\CreneauxService;
use App\Guichet\Application\Service\GuichetMailer;
use App\Guichet\Application\DTO\EchangePublicRequest;
use App\Guichet\Domain\Entity\Demande;
use App\Guichet\Domain\Entity\Echange;
use App\Guichet\Domain\Enum\AuteurEchange;
use App\Guichet\Domain\Repository\EchangeRepositoryInterface;
use App\Guichet\Domain\Enum\StatutDemande;
use App\Guichet\Domain\Repository\DemandeRepositoryInterface;
use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;
use App\Shared\Domain\Exception\DomainException;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Parcours du public, sans compte : choisir un type de demande, vérifier son e-mail, déposer (≤ 5 pièces),
 * suivre l'avancement et prendre rendez-vous.
 */
class GuichetPublicUseCase
{
    private const PIECES_MAX = 5;
    private const CODE_VALIDITE = 900;
    private const MESSAGES_SANS_REPONSE_MAX = 3;

    public function __construct(
        private readonly DemandeRepositoryInterface $demandes,
        private readonly EchangeRepositoryInterface $echanges,
        private readonly CourrierRepositoryInterface $courriers,
        private readonly RendezVousRepositoryInterface $rendezVous,
        private readonly FichierService $fichiers,
        private readonly OrganismeRepositoryInterface $annuaire,
        private readonly NumerotationService $numerotation,
        private readonly ReferentielService $referentiels,
        private readonly DestinatairesService $destinataires,
        private readonly CreneauxService $creneaux,
        private readonly AgendaUseCase $agenda,
        private readonly GuichetMailer $mailer,
        private readonly CaptchaService $captcha,
        private readonly Notifier $notifier,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%kernel.environment%')]
        private readonly string $environnement,
    ) {
    }

    /**
     * @return list<array{code: string, libelle: string, champs: list<array<string, mixed>>}>
     */
    public function types(): array
    {
        return array_map(static fn ($v) => ['code' => $v->getCode(), 'libelle' => $v->getLibelle(), 'champs' => $v->getMeta()['champs'] ?? []], $this->referentiels->liste(CodeReferentiel::TYPE_DEMANDE_GUICHET));
    }

    /**
     * @return list<array{code: string, libelle: string}>
     */
    public function typesOrganisation(): array
    {
        return array_map(static fn ($v) => ['code' => $v->getCode(), 'libelle' => $v->getLibelle()], $this->referentiels->liste(CodeReferentiel::TYPE_ORGANISATION));
    }

    /**
     * Envoie un code à six chiffres à l'adresse indiquée. Hors production, le code est aussi renvoyé pour la démonstration.
     *
     * @return array{envoye: bool, codeDemo?: string}
     */
    public function envoyerCode(string $email, ?string $captchaJeton = null, ?string $captchaReponse = null): array
    {
        $this->captcha->verifier($captchaJeton, $captchaReponse);
        $code = (string) random_int(100000, 999999);
        $entree = $this->cache->getItem($this->cle($email))->set($code)->expiresAfter(self::CODE_VALIDITE);
        $this->cache->save($entree);
        $this->mailer->envoyer($email, 'Votre code de vérification — Guichet PNSM', sprintf("Votre code de vérification est : %s\nIl est valable 15 minutes.", $code));

        return ['envoye' => true] + ($this->environnement === 'prod' ? [] : ['codeDemo' => $code]);
    }

    /**
     * @param array<string, mixed> $d champs du formulaire
     * @param list<UploadedFile> $envois pièces jointes
     *
     * @return array{reference: string, message: string}
     */
    public function deposer(array $d, array $envois): array
    {
        // Champ piège : un robot le remplit, on fait comme si la demande était reçue.
        if (!empty($d['siteWeb'])) {
            return ['reference' => 'PNSM/GU/0000/00000', 'message' => 'Votre demande a bien été reçue.'];
        }
        $nom = trim((string) ($d['nom'] ?? ''));
        $email = mb_strtolower(trim((string) ($d['email'] ?? '')));
        $objet = trim((string) ($d['objet'] ?? ''));
        $type = (string) ($d['type'] ?? '');
        ($nom !== '' && $objet !== '' && filter_var($email, \FILTER_VALIDATE_EMAIL)) || throw new DomainException('Nom, e-mail valide et objet de la demande sont obligatoires.', 422);
        mb_strlen($objet) <= 5000 && mb_strlen($nom) <= 160 || throw new DomainException('Texte trop long.', 422);
        $envois !== [] || throw new DomainException('Joignez au moins une pièce (courrier ou document).', 422);
        \count($envois) <= self::PIECES_MAX || throw new DomainException(sprintf('%d pièces au maximum.', self::PIECES_MAX), 422);
        $this->consommerCode($email, (string) ($d['codeEmail'] ?? ''));

        $valeur = $this->referentiels->exiger(CodeReferentiel::TYPE_DEMANDE_GUICHET, $type);
        $typeOrganisation = trim((string) ($d['typeOrganisation'] ?? '')) ?: null;
        $typeOrganisation === null || $this->referentiels->exiger(CodeReferentiel::TYPE_ORGANISATION, $typeOrganisation);
        $pays = mb_substr(trim((string) ($d['pays'] ?? '')), 0, 80) ?: null;
        $message = mb_substr(trim((string) ($d['message'] ?? '')), 0, 5000) ?: null;
        $champs = [];
        $saisis = \is_array($d['champs'] ?? null) ? $d['champs'] : [];
        foreach ($valeur->getMeta()['champs'] ?? [] as $def) {
            $v = trim((string) ($saisis[$def['code']] ?? ''));
            !($def['obligatoire'] ?? false) || $v !== '' || throw new DomainException(sprintf('« %s » est obligatoire.', $def['libelle']), 422);
            $v === '' || $champs[$def['code']] = mb_substr($v, 0, 500);
        }

        $pieces = array_map(fn (UploadedFile $f) => $this->fichiers->enregistrer($f), $envois);
        $createur = $this->destinataires->pourRoles([RoleCode::SECR_CENTRAL])[0] ?? throw new DomainException('Le guichet est momentanément indisponible.', 503);
        $organisation = trim((string) ($d['organisation'] ?? '')) ?: null;
        $expediteur = $organisation ? sprintf('%s (%s)', $nom, $organisation) : $nom;

        $courrier = Courrier::arrive(
            $this->numerotation->prochaine(TypeReference::COURRIER_ARRIVE), TypeCourrier::GUICHET, SourceCourrier::GUICHET, PrioriteCourrier::NORMALE, false,
            sprintf('[%s] %s', $valeur->getLibelle(), mb_substr($objet, 0, 1900)), $expediteur, null, null, \count($pieces), $pieces[0], $createur,
        );
        $this->courriers->save($courrier);

        $reference = $this->numerotation->prochaine(TypeReference::GUICHET);
        $demande = new Demande($reference, $type, $nom, $organisation, $email, mb_substr(trim((string) ($d['telephone'] ?? '')), 0, 40) ?: null, $objet, $champs, array_map(static fn ($p) => $p->getUuid()->toRfc4122(), $pieces), $courrier, $message, $typeOrganisation, $pays);
        $this->alimenterAnnuaire($organisation, $typeOrganisation, $nom, $email, $demande->getTelephone());
        $this->demandes->save($demande);

        $this->notifier->envoyer($this->destinataires->pourRoles([RoleCode::SECR_CENTRAL]), RubriqueNotification::COURRIER, 'Nouvelle demande du guichet', sprintf('%s — %s (%s).', $reference, $valeur->getLibelle(), $expediteur), '/guichet');
        $this->notifier->flush();

        $message = sprintf('Votre demande a bien été reçue sous la référence %s. Conservez-la pour suivre son avancement.', $reference);
        $this->mailer->envoyer($email, 'Accusé de réception — ' . $reference, $message);

        return ['reference' => $reference, 'message' => $message];
    }

    /**
     * Étapes publiques : jamais de détail interne, seulement la réponse une fois publiée et les échanges avec le secrétariat.
     *
     * @return array<string, mixed>
     */
    public function suivi(string $reference, string $email): array
    {
        $demande = $this->demandeDe($reference, $email);
        $statut = $demande->getStatut();
        $ordre = array_column(StatutDemande::cases(), 'value');

        return [
            'reference' => $demande->getReference(),
            'type' => $this->referentiels->libelle(CodeReferentiel::TYPE_DEMANDE_GUICHET, $demande->getType()),
            'recueAt' => $demande->getCreatedAt()->format(\DATE_ATOM),
            'statut' => $statut->value,
            'statutLibelle' => $statut->libellePublic(),
            'etapes' => array_map(static fn (StatutDemande $e) => ['code' => $e->value, 'libelle' => $e->libellePublic(), 'atteinte' => array_search($e->value, $ordre, true) <= array_search($statut->value, $ordre, true)], StatutDemande::cases()),
            'rendezVous' => ($rdv = $demande->getRendezVous()) === null ? null : ['debut' => $rdv->getDebutAt()->format(\DATE_ATOM), 'fin' => $rdv->getFinAt()->format(\DATE_ATOM), 'lieu' => $rdv->getLieu()],
            'reponse' => $demande->getReponse(),
            'echanges' => array_map(static fn (Echange $e) => ['auteur' => $e->getAuteur()->value, 'contenu' => $e->getContenu(), 'at' => $e->getCreatedAt()->format(\DATE_ATOM)], $this->echanges->findByDemande($demande)),
            'peutEcrire' => $demande->peutEchanger(),
        ];
    }

    /**
     * Le demandeur écrit au secrétariat depuis son suivi. Au plus trois messages d'affilée sans réponse d'un agent.
     *
     * @return array<string, mixed>
     */
    public function ecrire(EchangePublicRequest $d): array
    {
        if ($d->siteWeb) {
            return ['message' => 'Votre message a été transmis.'];
        }
        $this->captcha->verifier($d->captchaJeton, $d->captchaReponse);
        $demande = $this->demandeDe($d->reference, $d->email);
        $demande->peutEchanger() || throw new DomainException('Cette demande est clôturée : déposez une nouvelle demande.', 409);
        $this->echanges->compterPublicsSansReponse($demande) < self::MESSAGES_SANS_REPONSE_MAX || throw new DomainException('Votre message précédent est en attente de réponse : le secrétariat vous répondra prochainement.', 429);

        $demande->recevoirMessage();
        $this->echanges->save(new Echange($demande, AuteurEchange::PUBLIC, trim($d->message)));
        $this->demandes->save($demande);
        $this->notifier->envoyer($this->destinataires->pourRoles([RoleCode::SECR_CENTRAL]), RubriqueNotification::COURRIER, 'Nouveau message d\'un demandeur', sprintf('%s — %s a écrit au guichet.', $demande->getReference(), $demande->getNom()), '/guichet');
        $this->notifier->flush();

        return ['message' => 'Votre message a été transmis ; le secrétariat vous répondra par e-mail.'];
    }

    private function demandeDe(string $reference, string $email): Demande
    {
        $demande = $this->demandes->findOneByReference(trim($reference));
        ($demande !== null && $demande->correspond($email)) || throw new DomainException('Aucune demande ne correspond à cette référence et à cet e-mail.', 404);

        return $demande;
    }

    /**
     * @return list<array{debut: string, fin: string}>
     */
    public function creneaux(\DateTimeImmutable $jour): array
    {
        $jour <= new \DateTimeImmutable('+60 days') || throw new DomainException('Les rendez-vous ne sont ouverts que sur les 60 prochains jours.', 422);

        return $this->creneaux->libres($jour, $this->agenda->agentDuDirecteur());
    }

    /**
     * @return array{message: string}
     */
    public function demanderRendezVous(DemandeRdvPublicRequest $d): array
    {
        if ($d->siteWeb) {
            return ['message' => 'Votre demande de rendez-vous a été transmise.'];
        }
        $this->captcha->verifier($d->captchaJeton, $d->captchaReponse);
        $agent = $this->agenda->agentDuDirecteur();
        $libre = array_filter($this->creneaux->libres($d->debut, $agent), static fn ($c) => new \DateTimeImmutable($c['debut']) == $d->debut);
        $libre !== [] || throw new DomainException('Ce créneau n\'est plus disponible : choisissez-en un autre.', 409);

        $fin = new \DateTimeImmutable(array_values($libre)[0]['fin']);
        $rdv = new RendezVous(sprintf('Rendez-vous demandé : %s', $d->nom), $d->motif, null, $agent, null, $d->debut, $fin, StatutRendezVous::DEMANDE, [
            'nom' => $d->nom, 'organisation' => $d->organisation ?: null, 'email' => mb_strtolower($d->email), 'telephone' => $d->telephone ?: null,
        ]);
        $this->rendezVous->save($rdv);
        $this->agenda->notifierDemande($rdv);
        $this->mailer->envoyer($d->email, 'Demande de rendez-vous reçue', sprintf('Votre demande de rendez-vous du %s a été transmise ; le secrétariat vous confirmera le créneau.', $d->debut->format('d/m/Y à H:i')));

        return ['message' => 'Votre demande de rendez-vous a été transmise ; vous recevrez une confirmation par e-mail.'];
    }

    /** Chaque demandeur nourrit une fiche de l'annuaire, réutilisée pour ses demandes suivantes. */
    private function alimenterAnnuaire(?string $organisation, ?string $type, string $nom, string $email, ?string $telephone): void
    {
        if ($organisation === null || $this->annuaire->findOneByNom($organisation) !== null) {
            return;
        }
        $this->annuaire->save(new Organisme(mb_substr($organisation, 0, 180), null, $type ?? 'AUTRE', $nom, null, $email, $telephone, null));
    }

    private function consommerCode(string $email, string $code): void
    {
        $entree = $this->cache->getItem($this->cle($email));
        ($entree->isHit() && hash_equals((string) $entree->get(), trim($code))) || throw new DomainException('Code de vérification incorrect ou expiré.', 422);
        $this->cache->deleteItem($this->cle($email));
    }

    private function cle(string $email): string
    {
        return 'guichet_code_' . sha1(mb_strtolower(trim($email)));
    }
}

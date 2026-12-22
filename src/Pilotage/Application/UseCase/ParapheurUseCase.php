<?php

namespace App\Pilotage\Application\UseCase;

use App\Courrier\Application\Service\CourrierActionService;
use App\Courrier\Application\UseCase\ActionCourrierUseCase;
use App\Courrier\Domain\Entity\Courrier;
use App\Courrier\Domain\Enum\SensCourrier;
use App\Courrier\Domain\Enum\StatutCourrier;
use App\Document\Application\Service\ApprobationActions;
use App\Document\Application\Service\NoteServiceActions;
use App\Document\Application\UseCase\AttestationUseCase;
use App\Document\Application\UseCase\BonCommandeUseCase;
use App\Document\Domain\Entity\Attestation;
use App\Document\Domain\Entity\BonCommande;
use App\Document\Domain\Enum\StatutApprobation;
use App\Presence\Application\Service\AbsenceActionService;
use App\Presence\Application\UseCase\TraiterAbsenceUseCase;
use App\Presence\Domain\Entity\Absence;
use App\Presence\Domain\Enum\StatutAbsence;
use App\Document\Application\UseCase\NoteServiceUseCase;
use App\Document\Domain\Entity\NoteService;
use App\Document\Domain\Enum\StatutNote;
use App\Mission\Application\Service\MissionActionService;
use App\Mission\Application\UseCase\ActionMissionUseCase;
use App\Mission\Domain\Entity\Mission;
use App\Mission\Domain\Enum\StatutMission;
use App\Security\Application\Service\PermissionChecker;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Parapheur : tout ce qui attend le visa ou la signature de l'acteur, quel que soit le module d'origine.
 * Les actions passent par les cas d'usage de chaque module : mêmes règles, même historique, mêmes notifications.
 */
class ParapheurUseCase
{
    /** Actions que le parapheur propose : viser/valider, signer, rejeter. */
    private const ACTIONS = ['viser', 'valider', 'signer', 'rejeter'];
    private const TYPES = ['courrier', 'mission', 'note-service', 'attestation', 'bon-commande', 'absence'];
    /** Les congés parlent un autre vocabulaire : viser = vérifier, signer = accorder, rejeter = refuser. */
    private const ABSENCE = ['verifier' => 'viser', 'accorder' => 'signer', 'refuser' => 'rejeter'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PermissionChecker $permissions,
        private readonly CourrierActionService $courrierActions,
        private readonly MissionActionService $missionActions,
        private readonly NoteServiceActions $noteActions,
        private readonly ActionCourrierUseCase $courriers,
        private readonly ActionMissionUseCase $missions,
        private readonly NoteServiceUseCase $notes,
        private readonly ApprobationActions $approbations,
        private readonly AbsenceActionService $absenceActions,
        private readonly AttestationUseCase $attestations,
        private readonly BonCommandeUseCase $bons,
        private readonly TraiterAbsenceUseCase $absences,
    ) {
    }

    /**
     * @param string|null $type courrier | mission | note-service
     * @param string|null $etape viser | signer : ne garde que les documents à viser ou à signer
     *
     * @return array{items: list<array<string, mixed>>, compteurs: array<string, int>}
     */
    public function lister(Utilisateur $acteur, ?string $type, ?string $etape): array
    {
        $this->exigerAcces($acteur);
        $items = [...$this->courriers($acteur), ...$this->missions($acteur), ...$this->notes($acteur), ...$this->attestations($acteur), ...$this->bonsCommande($acteur), ...$this->conges($acteur)];

        $compteurs = ['total' => \count($items)] + array_fill_keys(self::TYPES, 0);
        foreach ($items as $i) {
            ++$compteurs[$i['type']];
        }
        $items = array_filter($items, static fn (array $i) => ($type === null || $i['type'] === $type) && ($etape === null || $i['etape'] === $etape));
        usort($items, static fn ($a, $b) => $a['deposeAt'] <=> $b['deposeAt']);

        return ['items' => array_values($items), 'compteurs' => $compteurs];
    }

    public function agir(Utilisateur $acteur, string $type, int $id, string $action, ?string $motif): void
    {
        $this->exigerAcces($acteur);
        \in_array($action, self::ACTIONS, true) || throw new DomainException('Action inconnue : viser, valider, signer ou rejeter.', 422);
        match ($type) {
            'courrier' => $this->courriers->execute($id, $action, $acteur, $motif),
            'mission' => $this->missions->execute($id, $action, $acteur, $motif),
            'note-service' => $this->notes->action($id, $action, $acteur, $motif),
            'attestation' => $this->attestations->action($id, $action === 'valider' ? 'viser' : $action, $acteur, $motif),
            'bon-commande' => $this->bons->action($id, $action === 'valider' ? 'viser' : $action, $acteur, $motif),
            'absence' => $this->absences->execute($id, (string) array_search($action, self::ABSENCE, true) ?: throw new DomainException('Action impossible sur un congé.', 422), $acteur, $motif),
            default => throw new DomainException('Type de document inconnu.', 422),
        };
    }

    /**
     * Signe plusieurs documents ; un échec n'arrête pas les autres.
     *
     * @param list<array{type?: string, id?: int}> $documents
     *
     * @return list<array{type: string, id: int, signe: bool, erreur: ?string}>
     */
    public function signerGroupe(Utilisateur $acteur, array $documents): array
    {
        $this->exigerAcces($acteur);
        $resultats = [];
        foreach ($documents as $doc) {
            $type = (string) ($doc['type'] ?? '');
            $id = (int) ($doc['id'] ?? 0);
            try {
                $this->agir($acteur, $type, $id, 'signer', null);
                $resultats[] = ['type' => $type, 'id' => $id, 'signe' => true, 'erreur' => null];
            } catch (DomainException $e) {
                $resultats[] = ['type' => $type, 'id' => $id, 'signe' => false, 'erreur' => $e->getMessage()];
            }
        }

        return $resultats;
    }

    public function compter(Utilisateur $acteur): int
    {
        return $this->permissions->accedeAuParapheur($acteur) ? \count($this->lister($acteur, null, null)['items']) : 0;
    }

    private function exigerAcces(Utilisateur $acteur): void
    {
        $this->permissions->accedeAuParapheur($acteur) || throw new ForbiddenException('Le parapheur est réservé à ceux qui visent ou signent.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function courriers(Utilisateur $acteur): array
    {
        $courriers = $this->em->createQueryBuilder()->select('c')->from(Courrier::class, 'c')
            ->where('c.sens = :depart AND c.statut IN (:statuts)')
            ->setParameter('depart', SensCourrier::DEPART)->setParameter('statuts', [StatutCourrier::EN_VISA, StatutCourrier::A_SIGNER])->getQuery()->getResult();

        return $this->items('courrier', $courriers, $acteur, $this->courrierActions->disponibles(...), static fn (Courrier $c) => [$c->getReference(), $c->getObjet(), $c->getType()->value, $c->getPriorite()->value !== 'NORMALE']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function missions(Utilisateur $acteur): array
    {
        $missions = $this->em->createQueryBuilder()->select('m')->from(Mission::class, 'm')
            ->where('m.statut IN (:statuts)')->setParameter('statuts', [StatutMission::A_VALIDER, StatutMission::A_SIGNER])->getQuery()->getResult();

        return $this->items('mission', $missions, $acteur, $this->missionActions->disponibles(...), static fn (Mission $m) => [$m->getReference(), $m->getObjet(), $m->getType()->value, false]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function notes(Utilisateur $acteur): array
    {
        $notes = $this->em->createQueryBuilder()->select('n')->from(NoteService::class, 'n')
            ->where('n.statut = :statut')->setParameter('statut', StatutNote::EN_VISA)->getQuery()->getResult();

        return $this->items('note-service', $notes, $acteur, $this->noteActions->disponibles(...), static fn (NoteService $n) => [$n->getReference(), $n->getTitre(), 'NOTE_SERVICE', false]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function attestations(Utilisateur $acteur): array
    {
        $liste = $this->em->createQueryBuilder()->select('a')->from(Attestation::class, 'a')
            ->where('a.statut = :statut')->setParameter('statut', StatutApprobation::A_SIGNER)->getQuery()->getResult();

        return $this->items('attestation', $liste, $acteur, $this->approbations->disponibles(...), static fn (Attestation $a) => [$a->getReference(), $a->getIntitule(), 'ATTESTATION_' . $a->getType(), false]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function bonsCommande(Utilisateur $acteur): array
    {
        $liste = $this->em->createQueryBuilder()->select('b')->from(BonCommande::class, 'b')
            ->where('b.statut IN (:statuts)')->setParameter('statuts', [StatutApprobation::EN_VISA, StatutApprobation::A_SIGNER])->getQuery()->getResult();

        return $this->items('bon-commande', $liste, $acteur, $this->approbations->disponibles(...), static fn (BonCommande $b) => [$b->getReference(), $b->getFournisseur() . ' — ' . $b->getObjet() . ' (' . number_format($b->getMontant(), 0, ',', ' ') . ' FCFA)', 'BON_COMMANDE', false]);
    }

    /**
     * Demandes de congé en attente de vérification ou de décision.
     *
     * @return list<array<string, mixed>>
     */
    private function conges(Utilisateur $acteur): array
    {
        $liste = $this->em->createQueryBuilder()->select('a')->from(Absence::class, 'a')
            ->where('a.statut IN (:statuts)')->setParameter('statuts', [StatutAbsence::AVIS_DONNE, StatutAbsence::VERIFIEE])->getQuery()->getResult();
        $traduire = fn (Absence $a, Utilisateur $u): array => array_values(array_map(static fn (string $x) => self::ABSENCE[$x], array_filter($this->absenceActions->disponibles($a, $u), static fn (string $x) => isset(self::ABSENCE[$x]))));

        return $this->items('absence', $liste, $acteur, $traduire, static fn (Absence $a) => [
            sprintf('ABS-%04d', $a->getId()),
            sprintf('%s %s — du %s au %s (%d j)', $a->getAgent()->getPrenoms(), $a->getAgent()->getNom(), $a->getDateDebut()->format('d/m/Y'), $a->getDateFin()->format('d/m/Y'), $a->getNbJours()),
            $a->getType()->value, false,
        ]);
    }

    /**
     * @param list<object> $documents
     * @param callable(object, Utilisateur): list<string> $disponibles
     * @param callable(object): array{0: string, 1: string, 2: string, 3: bool} $resume
     *
     * @return list<array<string, mixed>>
     */
    private function items(string $type, array $documents, Utilisateur $acteur, callable $disponibles, callable $resume): array
    {
        $items = [];
        foreach ($documents as $doc) {
            $actions = array_values(array_intersect($disponibles($doc, $acteur), self::ACTIONS));
            if (array_intersect($actions, ['viser', 'valider', 'signer']) === []) {
                continue;
            }
            [$reference, $objet, $nature, $urgent] = $resume($doc);
            $items[] = [
                'type' => $type, 'id' => $doc->getId(), 'reference' => $reference, 'objet' => $objet, 'nature' => $nature, 'urgent' => $urgent,
                'etape' => \in_array('signer', $actions, true) ? 'signer' : 'viser', 'etapeCircuit' => $doc->getEtape(),
                'redacteur' => $doc->getCreateur()?->getNomComplet(), 'deposeAt' => $doc->getUpdatedAt()?->format(\DATE_ATOM) ?? $doc->getCreatedAt()->format(\DATE_ATOM),
                'actions' => $actions,
            ];
        }

        return $items;
    }
}

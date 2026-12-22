<?php

namespace App\Presence\Application\Service;

use App\Mission\Domain\Enum\TypeMission;
use App\Mission\Domain\Repository\MissionRepositoryInterface;
use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\CalendrierService;
use App\Presence\Domain\Enum\ModePointage;
use App\Presence\Domain\Enum\StatutJour;
use App\Presence\Domain\Repository\AbsenceRepositoryInterface;
use App\Presence\Domain\Repository\PointageRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Statut du jour de chaque agent, tableau du jour par pôle, taux de présence et d'activité.
 * Un agent ne voit que sa portée : tout le programme, ses pôles, ou lui seul.
 */
class AnalysePresenceService
{
    private const JOURS_MAX = 120;

    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly AbsenceRepositoryInterface $absences,
        private readonly MissionRepositoryInterface $missions,
        private readonly PointageRepositoryInterface $pointages,
        private readonly CalendrierService $calendrier,
        private readonly PerimetreService $perimetre,
        private readonly PointageService $pointageService,
    ) {
    }

    /**
     * @param list<Agent> $agents
     *
     * @return array<int, StatutJour> par identifiant d'agent
     */
    public function statuts(\DateTimeImmutable $jour, array $agents, ?\DateTimeImmutable $maintenant = null): array
    {
        $jour = $jour->setTime(0, 0);
        $aujourdhui = ($maintenant ?? new \DateTimeImmutable())->setTime(0, 0);
        $ouvre = $this->calendrier->estJourOuvre($jour);
        $absents = $ouvre ? $this->absences->agentsAbsentsLe($jour) : [];
        $enMission = $ouvre ? $this->missions->agentsEnMissionLe($jour) : [];
        $pointes = $ouvre ? $this->pointages->parAgentLe($jour) : [];

        $resultat = [];
        foreach ($agents as $agent) {
            $id = (int) $agent->getId();
            $resultat[$id] = match (true) {
                !$ouvre => StatutJour::NON_OUVRE,
                isset($absents[$id]) => StatutJour::ABSENCE_ACCORDEE,
                isset($enMission[$id]) => $enMission[$id] === TypeMission::ATELIER ? StatutJour::EN_ATELIER : StatutJour::EN_MISSION,
                isset($pointes[$id]) => $pointes[$id]->getMode() === ModePointage::TELETRAVAIL ? StatutJour::TELETRAVAIL : StatutJour::PRESENT,
                $jour < $aujourdhui => StatutJour::ABSENT_NON_JUSTIFIE,
                default => StatutJour::NON_POINTE,
            };
        }

        return $resultat;
    }

    /**
     * @return array<string, mixed>
     */
    public function tableauDuJour(Utilisateur $acteur, \DateTimeImmutable $jour): array
    {
        $agents = $this->agentsDeLaPortee($acteur);
        $statuts = $this->statuts($jour, $agents);
        $pointes = $this->pointages->parAgentLe($jour);

        $total = [];
        $poles = [];
        foreach ($agents as $agent) {
            $statut = $statuts[(int) $agent->getId()];
            $pointage = $pointes[(int) $agent->getId()] ?? null;
            $nom = $agent->getUnite()->getNom();

            $total[$statut->value] = ($total[$statut->value] ?? 0) + 1;
            $poles[$nom] ??= ['pole' => $nom, 'effectif' => 0, 'statuts' => [], 'agents' => []];
            ++$poles[$nom]['effectif'];
            $poles[$nom]['statuts'][$statut->value] = ($poles[$nom]['statuts'][$statut->value] ?? 0) + 1;
            $poles[$nom]['agents'][] = [
                'agentId' => $agent->getId(), 'nom' => $agent->getPrenoms() . ' ' . $agent->getNom(), 'statut' => $statut->value, 'photo' => $agent->getCompte()?->getPhoto()?->toRfc4122(),
                'arrivee' => $pointage?->getArriveeAt()->format('H:i'), 'depart' => $pointage?->getDepartAt()?->format('H:i'),
                'enRetard' => $pointage !== null && $this->pointageService->enRetard($pointage),
            ];
        }

        return ['date' => $jour->format('Y-m-d'), 'effectif' => \count($agents), 'statuts' => $total, 'poles' => array_values($poles)];
    }

    /**
     * Taux par unité sur une période (semaine, 5_jours, depuis_debut) : jours ouvrés écoulés seulement.
     * Présence = bureau ou télétravail ; activité = présence, mission ou atelier.
     *
     * @return array<string, mixed>
     */
    public function taux(Utilisateur $acteur, string $periode, ?\DateTimeImmutable $maintenant = null): array
    {
        $aujourdhui = ($maintenant ?? new \DateTimeImmutable())->setTime(0, 0);
        $jours = $this->joursDePeriode($periode, $aujourdhui);
        $agents = $this->agentsDeLaPortee($acteur);

        $unites = [];
        $global = ['effectif' => \count($agents), 'presences' => 0, 'activites' => 0, 'jours' => \count($jours)];
        foreach ($jours as $jour) {
            foreach ($this->statuts($jour, $agents, $aujourdhui) as $id => $statut) {
                $nom = $this->nomUnite($agents, $id);
                $unites[$nom] ??= ['unite' => $nom, 'effectif' => 0, 'presences' => 0, 'activites' => 0];
                $global['presences'] += (int) $statut->estPresence();
                $global['activites'] += (int) $statut->estActivite();
                $unites[$nom]['presences'] += (int) $statut->estPresence();
                $unites[$nom]['activites'] += (int) $statut->estActivite();
            }
        }
        foreach ($agents as $agent) {
            $unites[$agent->getUnite()->getNom()] ??= ['unite' => $agent->getUnite()->getNom(), 'effectif' => 0, 'presences' => 0, 'activites' => 0];
            ++$unites[$agent->getUnite()->getNom()]['effectif'];
        }

        return [
            'periode' => $periode,
            'du' => $jours !== [] ? $jours[0]->format('Y-m-d') : null,
            'au' => $jours !== [] ? end($jours)->format('Y-m-d') : null,
            'joursOuvres' => \count($jours),
            'global' => $this->taux2($global, \count($jours)),
            'unites' => array_values(array_map(fn (array $u) => $this->taux2($u, \count($jours)), $unites)),
        ];
    }

    /**
     * @return list<Agent>
     */
    public function agentsDeLaPortee(Utilisateur $acteur): array
    {
        $portee = $this->perimetre->portee($acteur);

        return $this->agents->findPortee($portee->programme ? null : $portee->uniteIds, $portee->agentId);
    }

    /**
     * @param array<string, mixed> $ligne
     *
     * @return array<string, mixed>
     */
    private function taux2(array $ligne, int $jours): array
    {
        $capacite = max(1, $ligne['effectif'] * $jours);
        unset($ligne['jours']);

        return [...$ligne, 'tauxPresence' => round(100 * $ligne['presences'] / $capacite, 1), 'tauxActivite' => round(100 * $ligne['activites'] / $capacite, 1)];
    }

    /**
     * @param list<Agent> $agents
     */
    private function nomUnite(array $agents, int $agentId): string
    {
        foreach ($agents as $agent) {
            if ($agent->getId() === $agentId) {
                return $agent->getUnite()->getNom();
            }
        }

        return '';
    }

    /**
     * @return list<\DateTimeImmutable> jours ouvrés écoulés, du plus ancien au plus récent
     */
    private function joursDePeriode(string $periode, \DateTimeImmutable $aujourdhui): array
    {
        $debut = match ($periode) {
            'semaine' => $aujourdhui->modify('monday this week'),
            'depuis_debut' => $this->pointages->premierJour() ?? $aujourdhui,
            default => $aujourdhui->modify('-14 days'),
        };
        $debut = max($debut, $aujourdhui->modify('-' . self::JOURS_MAX . ' days'));

        $jours = [];
        for ($jour = $debut; $jour <= $aujourdhui; $jour = $jour->modify('+1 day')) {
            if ($this->calendrier->estJourOuvre($jour)) {
                $jours[] = $jour;
            }
        }

        return $periode === '5_jours' || !\in_array($periode, ['semaine', 'depuis_debut'], true) ? \array_slice($jours, -5) : $jours;
    }
}

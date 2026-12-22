<?php

namespace App\Tests\Projet;

use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Entity\Unite;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Projet\Application\Service\SuiviProjetService;
use App\Projet\Domain\Circuit\ProjetCircuit;
use App\Projet\Domain\Entity\Jalon;
use App\Projet\Domain\Entity\Projet;
use App\Projet\Domain\Enum\Meteo;
use App\Projet\Domain\Enum\StatutJalon;
use App\Projet\Domain\Enum\StatutProjet;
use App\Security\Domain\Entity\Utilisateur;
use PHPUnit\Framework\TestCase;

final class SuiviProjetTest extends TestCase
{
    private const MAINTENANT = '2026-12-22';

    private function service(): SuiviProjetService
    {
        $parametres = $this->createStub(ParametreService::class);
        $parametres->method('getInt')->willReturnCallback(static fn (ParametreCle $c) => (int) $c->defaut());

        return new SuiviProjetService($parametres);
    }

    /**
     * @param list<array{0: int, 1: string, 2: StatutJalon}> $jalons poids, échéance, statut
     */
    private function projet(array $jalons, string $debut = '2026-10-23', string $fin = '2027-02-20'): Projet
    {
        $projet = new Projet('PNSM/PRJ/2026/001', $this->createStub(Unite::class), $this->createStub(Agent::class), $this->createStub(Utilisateur::class));
        $projet->decrire('Projet', null, null, null, new \DateTimeImmutable($debut), new \DateTimeImmutable($fin), null, $this->createStub(Agent::class));
        foreach ($jalons as [$poids, $echeance, $statut]) {
            $jalon = new Jalon($projet, 'Jalon', $poids, new \DateTimeImmutable($echeance), null);
            $jalon->avancer($statut, new \DateTimeImmutable());
            $projet->ajouterJalon($jalon);
        }

        return $projet;
    }

    public function testAvancementTermineEnEntierEtEnCoursPourMoitie(): void
    {
        $projet = $this->projet([[30, '2026-11-01', StatutJalon::TERMINE], [40, '2027-01-10', StatutJalon::EN_COURS], [30, '2027-02-10', StatutJalon::A_VENIR]]);
        self::assertSame(50.0, $this->service()->avancement($projet));
        self::assertSame(100, $projet->poidsTotal());
    }

    public function testMeteoVerteQuandTout_VaBien(): void
    {
        $projet = $this->projet([[50, '2026-12-01', StatutJalon::TERMINE], [50, '2027-02-10', StatutJalon::EN_COURS]]);
        self::assertSame(Meteo::VERT, $this->service()->evaluer($projet, new \DateTimeImmutable(self::MAINTENANT))['meteo']);
    }

    public function testUnJalonEnRetardMetLaMeteoALOrange(): void
    {
        $projet = $this->projet([[50, '2026-12-01', StatutJalon::TERMINE], [50, '2026-12-10', StatutJalon::EN_COURS]]);
        $e = $this->service()->evaluer($projet, new \DateTimeImmutable(self::MAINTENANT));
        self::assertSame(Meteo::ORANGE, $e['meteo']);
        self::assertSame(1, $e['jalonsEnRetard']);
    }

    public function testDeuxJalonsEnRetardOuRetardLongMettentLeRouge(): void
    {
        $deux = $this->projet([[50, '2026-12-01', StatutJalon::A_VENIR], [50, '2026-12-10', StatutJalon::A_VENIR]]);
        self::assertSame(Meteo::ROUGE, $this->service()->evaluer($deux, new \DateTimeImmutable(self::MAINTENANT))['meteo']);

        $long = $this->projet([[100, '2026-10-01', StatutJalon::A_VENIR]], '2026-09-01', '2027-06-01');
        $e = $this->service()->evaluer($long, new \DateTimeImmutable(self::MAINTENANT));
        self::assertSame(Meteo::ROUGE, $e['meteo']);
        self::assertGreaterThan(60, $e['retardMaxJours']);
    }

    public function testEcartAvecLeCalendrierEtSuspension(): void
    {
        // À mi-parcours (50 % attendu) sans rien de fait, mais aucun jalon échu : écart de 50 points, donc rouge.
        $projet = $this->projet([[100, '2027-02-10', StatutJalon::A_VENIR]]);
        $e = $this->service()->evaluer($projet, new \DateTimeImmutable(self::MAINTENANT));
        self::assertGreaterThan(45, $e['ecart']);
        self::assertSame(Meteo::ROUGE, $e['meteo']);

        $suspendu = $this->projet([[100, '2027-02-10', StatutJalon::TERMINE]]);
        $suspendu->changerEtape(StatutProjet::SUSPENDU->value);
        self::assertSame(Meteo::ORANGE, $this->service()->evaluer($suspendu, new \DateTimeImmutable(self::MAINTENANT))['meteo']);

        $termine = $this->projet([[100, '2026-11-01', StatutJalon::A_VENIR]]);
        $termine->changerEtape(StatutProjet::TERMINE->value);
        self::assertSame(Meteo::VERT, $this->service()->evaluer($termine, new \DateTimeImmutable(self::MAINTENANT))['meteo']);
    }

    public function testCircuitProjet(): void
    {
        $actions = array_map(static fn ($t) => $t->action, (new ProjetCircuit())->transitions());
        self::assertSame(['demarrer', 'suspendre', 'reprendre', 'cloturer'], $actions);
    }
}

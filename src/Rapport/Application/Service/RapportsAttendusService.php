<?php

namespace App\Rapport\Application\Service;

use App\Notification\Application\Service\Notifier;
use App\Notification\Domain\Enum\RubriqueNotification;
use App\Organisation\Domain\Entity\Unite;
use App\Organisation\Domain\Enum\UniteType;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Organisation\Domain\Repository\UniteRepositoryInterface;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use App\Rapport\Domain\Entity\Rapport;
use App\Rapport\Domain\Repository\RapportRepositoryInterface;
use App\Security\Application\Service\DestinatairesService;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Enum\RoleCode;
use App\Shared\Application\Service\NumerotationService;
use App\Shared\Domain\Enum\TypeReference;

/**
 * Ouvre en brouillon les rapports périodiques attendus : pour chaque type dont la périodicité est renseignée
 * (mensuelle, trimestrielle, annuelle), le rapport de la dernière période écoulée, une fois par pôle ou une fois pour la Direction.
 * Le rédacteur est le responsable du pôle ; les synthèses de la Direction vont au suivi-évaluation. Sans doublon, donc sans risque à relancer.
 */
class RapportsAttendusService
{
    private const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public function __construct(
        private readonly ReferentielService $referentiels,
        private readonly RapportRepositoryInterface $rapports,
        private readonly UniteRepositoryInterface $unites,
        private readonly AgentRepositoryInterface $agents,
        private readonly DestinatairesService $destinataires,
        private readonly NumerotationService $numerotation,
        private readonly EcheanceRapportService $echeances,
        private readonly Notifier $notifier,
    ) {
    }

    /**
     * @return array{crees: int, sansRedacteur: list<string>}
     */
    public function generer(\DateTimeImmutable $jour): array
    {
        $crees = 0;
        $sansRedacteur = [];
        $suiviEval = $this->destinataires->pourRoles([RoleCode::SUIVI_EVAL])[0] ?? null;
        foreach ($this->referentiels->liste(CodeReferentiel::TYPE_RAPPORT) as $type) {
            $meta = $type->getMeta() ?? [];
            $periode = $this->periode($meta['periodicite'] ?? null, $jour);
            if ($periode === null) {
                continue;
            }
            [$debut, $fin, $libellePeriode] = $periode;
            $direction = ($meta['circuit'] ?? Rapport::CIRCUIT_POLE) === Rapport::CIRCUIT_DIRECTION;
            $cibles = $direction
                ? [[$suiviEval === null ? null : $this->agents->findOneByCompte($suiviEval)?->getUnite(), $suiviEval]]
                : array_map(fn (Unite $u) => [$u, $u->getResponsable()?->getCompte()], array_filter($this->unites->findAllOrdered(), static fn (Unite $u) => $u->getType() === UniteType::POLE_TECHNIQUE));

            foreach ($cibles as [$unite, $redacteur]) {
                if (!$unite instanceof Unite || !$redacteur instanceof Utilisateur) {
                    $sansRedacteur[] = sprintf('%s (%s)', $unite?->getNom() ?? 'Direction', $type->getLibelle());
                    continue;
                }
                if ($this->rapports->existePourPeriode($type->getCode(), $unite, $debut)) {
                    continue;
                }
                $rapport = new Rapport($this->numerotation->prochaine(TypeReference::RAPPORT), $type->getCode(), $meta['circuit'] ?? Rapport::CIRCUIT_POLE, $meta['rubriques'] ?? [], $unite, $redacteur);
                $rapport->rediger(sprintf('%s — %s — %s', $type->getLibelle(), $unite->getNom(), $libellePeriode), $debut, $fin, $this->echeances->calculer($meta['echeance'] ?? null, $fin), [], null, null);
                $this->rapports->save($rapport);
                $this->notifier->envoyer([$redacteur], RubriqueNotification::RAPPORT, 'Rapport attendu', sprintf('%s — %s, à rendre %s.', $rapport->getReference(), $rapport->getTitre(), $rapport->getEcheance() ? 'avant le ' . $rapport->getEcheance()->format('d/m/Y') : 'dès que possible'), '/rapports/' . $rapport->getId());
                ++$crees;
            }
        }
        $sansRedacteur === [] || $this->notifier->envoyer($this->destinataires->pourRoles([RoleCode::SUIVI_EVAL]), RubriqueNotification::RAPPORT, 'Rapports attendus sans rédacteur', 'Aucun responsable de compte pour : ' . implode(', ', $sansRedacteur) . '. Renseignez-le dans l\'organisation.', '/rapports', true);
        $this->notifier->flush();

        return ['crees' => $crees, 'sansRedacteur' => $sansRedacteur];
    }

    /**
     * Dernière période écoulée à la date donnée.
     *
     * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable, 2: string}|null début, fin, libellé
     */
    private function periode(?string $periodicite, \DateTimeImmutable $jour): ?array
    {
        $jour = $jour->setTime(0, 0);
        $annee = (int) $jour->format('Y');
        $mois = (int) $jour->format('n');

        return match ($periodicite) {
            'MENSUELLE' => [$d = $jour->modify('first day of last month'), $d->modify('last day of this month'), sprintf('%s %d', self::MOIS[(int) $d->format('n') - 1], (int) $d->format('Y'))],
            'TRIMESTRIELLE' => $this->trimestre($annee, $mois),
            'ANNUELLE' => [new \DateTimeImmutable(($annee - 1) . '-01-01'), new \DateTimeImmutable(($annee - 1) . '-12-31'), (string) ($annee - 1)],
            default => null,
        };
    }

    /**
     * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable, 2: string}
     */
    private function trimestre(int $annee, int $mois): array
    {
        $courant = intdiv($mois - 1, 3);
        [$t, $a] = $courant === 0 ? [3, $annee - 1] : [$courant - 1, $annee];
        $debut = new \DateTimeImmutable(sprintf('%d-%02d-01', $a, $t * 3 + 1));

        return [$debut, $debut->modify('last day of +2 months'), sprintf('%s trimestre %d', $t === 0 ? '1er' : ($t + 1) . 'e', $a)];
    }
}

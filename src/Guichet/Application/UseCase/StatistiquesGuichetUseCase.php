<?php

namespace App\Guichet\Application\UseCase;

use App\Accueil\Domain\Entity\RendezVous;
use App\Guichet\Domain\Entity\Demande;
use App\Parametrage\Application\Service\ReferentielService;
use App\Parametrage\Domain\Enum\CodeReferentiel;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Statistiques du guichet : demandes par type et statut, délai moyen de réponse, rendez-vous par statut.
 */
class StatistiquesGuichetUseCase
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly ReferentielService $referentiels)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(?\DateTimeImmutable $du, ?\DateTimeImmutable $au): array
    {
        $qb = $this->em->createQueryBuilder()->select('d')->from(Demande::class, 'd');
        $du === null || $qb->andWhere('d.createdAt >= :du')->setParameter('du', $du);
        $au === null || $qb->andWhere('d.createdAt < :au')->setParameter('au', $au->modify('+1 day'));
        /** @var list<Demande> $demandes */
        $demandes = $qb->getQuery()->getResult();

        $parType = $parStatut = $parQualification = [];
        $delais = [];
        foreach ($demandes as $d) {
            $parType[$d->getType()] = ($parType[$d->getType()] ?? 0) + 1;
            $parStatut[$d->getStatut()->value] = ($parStatut[$d->getStatut()->value] ?? 0) + 1;
            $q = $d->getQualification() ?? 'NON_QUALIFIEE';
            $parQualification[$q] = ($parQualification[$q] ?? 0) + 1;
            if ($d->getReponduAt() !== null) {
                $delais[] = ($d->getReponduAt()->getTimestamp() - $d->getCreatedAt()->getTimestamp()) / 86400;
            }
        }

        $rdv = $this->em->createQueryBuilder()->select('r')->from(RendezVous::class, 'r')->where('r.demandeur IS NOT NULL')->getQuery()->getResult();
        $parStatutRdv = [];
        foreach ($rdv as $r) {
            $parStatutRdv[$r->getStatut()->value] = ($parStatutRdv[$r->getStatut()->value] ?? 0) + 1;
        }

        return [
            'total' => \count($demandes),
            'parType' => $this->lignes($parType, fn (string $c) => $this->referentiels->libelle(CodeReferentiel::TYPE_DEMANDE_GUICHET, $c)),
            'parStatut' => $this->lignes($parStatut, static fn (string $c) => $c),
            'parQualification' => $this->lignes($parQualification, fn (string $c) => $c === 'NON_QUALIFIEE' ? 'Non qualifiée' : $this->referentiels->libelle(CodeReferentiel::QUALIFICATION_DEMANDE, $c)),
            'delaiMoyenReponseJours' => $delais === [] ? null : round(array_sum($delais) / \count($delais), 1),
            'rendezVousParStatut' => $this->lignes($parStatutRdv, static fn (string $c) => $c),
        ];
    }

    /**
     * @param array<string, int> $compte
     *
     * @return list<array{code: string, libelle: ?string, nombre: int}>
     */
    private function lignes(array $compte, callable $libelle): array
    {
        arsort($compte);

        return array_map(static fn (string $c, int $n) => ['code' => $c, 'libelle' => $libelle($c), 'nombre' => $n], array_keys($compte), $compte);
    }
}

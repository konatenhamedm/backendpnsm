<?php

namespace App\Personnel\Application\UseCase;

use App\Organisation\Application\Service\PerimetreService;
use App\Organisation\Domain\Entity\Agent;
use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Security\Domain\Entity\Utilisateur;

/**
 * Photographie des effectifs (par pôle, statut, catégorie, site) et départs à la retraite à venir.
 */
class EffectifsUseCase
{
    /** Horizon des alertes : les trois seuils du cahier des charges, jusqu'à 3 ans. */
    private const HORIZON_MOIS = 36;

    public function __construct(
        private readonly AgentRepositoryInterface $agents,
        private readonly PerimetreService $perimetre,
        private readonly ParametreService $parametres,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(Utilisateur $acteur): array
    {
        $portee = $this->perimetre->portee($acteur);
        $agents = array_values(array_filter($this->agents->findPortee($portee->programme ? null : $portee->uniteIds, $portee->agentId), static fn (Agent $a) => $a->isActive()));
        $age = $this->parametres->getInt(ParametreCle::AGE_RETRAITE);
        $compter = static function (callable $cle) use ($agents): array {
            $compte = [];
            foreach ($agents as $a) {
                $k = (string) ($cle($a) ?? 'NON_RENSEIGNE');
                $compte[$k] = ($compte[$k] ?? 0) + 1;
            }
            arsort($compte);

            return $compte;
        };

        $limite = new \DateTimeImmutable(sprintf('+%d months', self::HORIZON_MOIS));
        $retraites = array_filter($agents, static fn (Agent $a) => $a->dateRetraite($age) <= $limite);
        usort($retraites, static fn (Agent $a, Agent $b) => $a->dateRetraite($age) <=> $b->dateRetraite($age));

        return [
            'total' => \count($agents),
            'parUnite' => $compter(static fn (Agent $a) => $a->getUnite()->getNom()),
            'parStatut' => $compter(static fn (Agent $a) => $a->getStatut()->value),
            'parCategorie' => $compter(static fn (Agent $a) => $a->getCategorie()),
            'parSite' => $compter(static fn (Agent $a) => $a->getSite()->value),
            'alertesRetraite' => array_map(static fn (Agent $a) => [
                'agentId' => $a->getId(), 'agent' => $a->getPrenoms() . ' ' . $a->getNom(), 'unite' => $a->getUnite()->getNom(),
                'dateRetraite' => $a->dateRetraite($age)->format('Y-m-d'),
                'moisRestants' => max(0, (int) round(($a->dateRetraite($age)->getTimestamp() - time()) / (30.44 * 86400))),
            ], array_values($retraites)),
        ];
    }
}

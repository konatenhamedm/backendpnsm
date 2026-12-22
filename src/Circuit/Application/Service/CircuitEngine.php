<?php

namespace App\Circuit\Application\Service;

use App\Circuit\Domain\Entity\EtapeCircuit;
use App\Circuit\Domain\Event\EtapeFranchie;
use App\Circuit\Domain\Model\CircuitDefinition;
use App\Circuit\Domain\Model\CircuitSujet;
use App\Circuit\Domain\Model\Transition;
use App\Security\Application\Service\DelegationService;
use App\Security\Domain\Entity\Utilisateur;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Exception\ForbiddenException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Moteur unique des circuits de validation : il vérifie l'étape, le rôle (délégation comprise),
 * le motif et la séparation des tâches, puis change l'étape et écrit l'historique.
 * L'appelant enregistre ensuite le dossier (flush).
 */
class CircuitEngine
{
    /** @var array<string, CircuitDefinition> */
    private array $definitions = [];

    /**
     * @param iterable<CircuitDefinition> $definitions
     */
    public function __construct(
        #[AutowireIterator('app.circuit')] iterable $definitions,
        private readonly DelegationService $delegations,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $dispatcher,
    ) {
        foreach ($definitions as $definition) {
            $this->definitions[$definition->code()] = $definition;
        }
    }

    public function appliquer(CircuitSujet $sujet, string $action, Utilisateur $acteur, ?string $commentaire = null): Transition
    {
        $transition = $this->transition($sujet, $action)
            ?? throw new DomainException(sprintf('L\'action « %s » est impossible à l\'étape « %s ».', $action, $sujet->getEtape()), 409);

        $commentaire = $commentaire !== null && trim($commentaire) !== '' ? trim($commentaire) : null;
        if ($transition->motifObligatoire && $commentaire === null) {
            throw new DomainException('Un motif est obligatoire pour cette action.', 422);
        }
        $this->verifier($transition, $sujet, $acteur);

        $parDelegationDe = $transition->roles !== [] ? $this->delegations->delegantPour($acteur, $transition->roles) : null;
        $de = $sujet->getEtape();
        $sujet->changerEtape($transition->vers);
        $this->em->persist(new EtapeCircuit($sujet->codeCircuit(), (int) $sujet->getId(), $de, $transition->vers, $action, $acteur, $parDelegationDe, $commentaire));
        $this->dispatcher->dispatch(new EtapeFranchie($sujet, $transition, $acteur, $commentaire));

        return $transition;
    }

    /**
     * Passage d'étape automatique (date atteinte…) : aucun rôle ni motif exigé, l'historique note « système ».
     */
    public function appliquerSysteme(CircuitSujet $sujet, string $action): Transition
    {
        $transition = $this->transition($sujet, $action)
            ?? throw new DomainException(sprintf('L\'action « %s » est impossible à l\'étape « %s ».', $action, $sujet->getEtape()), 409);

        $de = $sujet->getEtape();
        $sujet->changerEtape($transition->vers);
        $this->em->persist(new EtapeCircuit($sujet->codeCircuit(), (int) $sujet->getId(), $de, $transition->vers, $action, null));
        $this->dispatcher->dispatch(new EtapeFranchie($sujet, $transition, null));

        return $transition;
    }

    /**
     * Actions que le circuit autorise à cet acteur à l'étape courante (rôle et séparation des tâches).
     * Les règles propres au dossier restent à vérifier par le module.
     *
     * @return list<Transition>
     */
    public function transitionsPossibles(CircuitSujet $sujet, Utilisateur $acteur): array
    {
        return array_values(array_filter(
            $this->definition($sujet)->transitions(),
            function (Transition $t) use ($sujet, $acteur) {
                try {
                    return \in_array($sujet->getEtape(), $t->depuis, true) && $this->verifier($t, $sujet, $acteur);
                } catch (ForbiddenException) {
                    return false;
                }
            },
        ));
    }

    /**
     * Étapes où cet acteur détient, par son rôle, une action du circuit : sert à la liste « à traiter ».
     *
     * @return list<string>
     */
    public function etapesActionnables(string $circuit, Utilisateur $acteur): array
    {
        $etapes = [];
        foreach ($this->definitions[$circuit]->transitions() as $t) {
            if ($t->roles !== [] && $this->delegations->aUnDesRoles($acteur, $t->roles)) {
                $etapes = [...$etapes, ...$t->depuis];
            }
        }

        return array_values(array_unique($etapes));
    }

    private function transition(CircuitSujet $sujet, string $action): ?Transition
    {
        foreach ($this->definition($sujet)->transitions() as $transition) {
            if ($transition->action === $action && \in_array($sujet->getEtape(), $transition->depuis, true)) {
                return $transition;
            }
        }

        return null;
    }

    private function verifier(Transition $transition, CircuitSujet $sujet, Utilisateur $acteur): true
    {
        if ($transition->roles !== [] && !$this->delegations->aUnDesRoles($acteur, $transition->roles)) {
            throw new ForbiddenException('Votre rôle ne permet pas cette action à cette étape.');
        }
        if ($transition->separationDesTaches && $sujet->getCreateur() === $acteur) {
            throw new ForbiddenException('Vous ne pouvez pas valider ou signer un dossier que vous avez créé.');
        }

        return true;
    }

    private function definition(CircuitSujet $sujet): CircuitDefinition
    {
        return $this->definitions[$sujet->codeCircuit()]
            ?? throw new \LogicException(sprintf('Circuit inconnu : %s.', $sujet->codeCircuit()));
    }
}

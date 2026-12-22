<?php

namespace App\Parametrage\Application\UseCase;

use App\Parametrage\Application\DTO\JourFerieRequest;
use App\Parametrage\Application\DTO\JourFerieResponse;
use App\Parametrage\Domain\Entity\JourFerie;
use App\Parametrage\Domain\Repository\JourFerieRepositoryInterface;
use App\Security\Application\Service\AuditLogger;
use App\Shared\Domain\Exception\DomainException;

/**
 * Saisie annuelle des jours fériés mobiles (fêtes religieuses, ponts exceptionnels).
 */
class JourFerieUseCase
{
    public function __construct(private readonly JourFerieRepositoryInterface $jours, private readonly AuditLogger $audit)
    {
    }

    /**
     * @return list<JourFerieResponse>
     */
    public function lister(): array
    {
        return array_map(JourFerieResponse::from(...), $this->jours->findAllOrdered());
    }

    public function ajouter(JourFerieRequest $demande): JourFerieResponse
    {
        $date = $demande->date ?? throw new DomainException('La date est obligatoire.');
        if ($this->jours->existsOn($date)) {
            throw new DomainException('Ce jour férié est déjà enregistré.', 409);
        }

        $jour = new JourFerie($date, $demande->libelle);
        $this->jours->save($jour);
        $this->audit->log('jour_ferie.ajoute', 'JourFerie', $jour->getId(), ['date' => $date->format('Y-m-d')]);

        return JourFerieResponse::from($jour);
    }

    public function supprimer(int $id): void
    {
        $this->jours->remove($this->jours->getById($id));
        $this->audit->log('jour_ferie.supprime', 'JourFerie', $id);
    }
}

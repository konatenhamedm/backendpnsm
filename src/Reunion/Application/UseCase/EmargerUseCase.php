<?php

namespace App\Reunion\Application\UseCase;

use App\Organisation\Domain\Repository\AgentRepositoryInterface;
use App\Reunion\Application\DTO\EmargerRequest;
use App\Reunion\Domain\Entity\Emargement;
use App\Reunion\Domain\Entity\Reunion;
use App\Reunion\Domain\Enum\StatutReunion;
use App\Reunion\Domain\Repository\ReunionRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;

/**
 * Page publique du QR code : sans compte, un participant signe sa présence tant que la séance est ouverte.
 */
class EmargerUseCase
{
    public function __construct(private readonly ReunionRepositoryInterface $reunions, private readonly AgentRepositoryInterface $agents)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function infos(string $code): array
    {
        $reunion = $this->reunions->getParCode($code);

        return [
            'reference' => $reunion->getReference(), 'titre' => $reunion->getTitre(), 'lieu' => $reunion->getLieu(),
            'debutAt' => $reunion->getDebutAt()->format(\DATE_ATOM), 'statut' => $reunion->getStatut()->value, 'finAt' => $reunion->getFinAt()->format(\DATE_ATOM), 'ouverte' => $this->ouverte($reunion), 'message' => $this->message($reunion),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function signer(string $code, EmargerRequest $d): array
    {
        $reunion = $this->reunions->getParCode($code);
        $this->ouverte($reunion) || throw new DomainException($this->message($reunion), 409);

        $agent = $d->matricule !== null && $d->matricule !== '' ? $this->agents->findOneByMatricule($d->matricule) : null;
        foreach ($reunion->getEmargements() as $e) {
            if (mb_strtolower($e->getNom()) === mb_strtolower(trim($d->nom)) || ($agent !== null && $e->getAgent()?->getId() === $agent->getId())) {
                throw new DomainException('Cette présence est déjà enregistrée.', 409);
            }
        }

        $signeAt = new \DateTimeImmutable();
        $reunion->emarger(new Emargement($reunion, $agent, trim($d->nom), $d->structure, $d->fonction, $d->contact, $d->signature, $signeAt));
        $this->reunions->save($reunion);

        return ['reference' => $reunion->getReference(), 'titre' => $reunion->getTitre(), 'signeLe' => $signeAt->format(\DATE_ATOM)];
    }

    private function ouverte(Reunion $reunion): bool
    {
        return $reunion->getStatut() === StatutReunion::EN_COURS;
    }

    private function message(Reunion $reunion): string
    {
        return match (true) {
            $reunion->getStatut() === StatutReunion::EN_COURS => 'La liste de présence est ouverte.',
            \in_array($reunion->getStatut(), [StatutReunion::PLANIFIEE, StatutReunion::CONVOQUEE], true) => 'La séance n\'est pas encore ouverte.',
            default => 'La séance est terminée : la liste de présence est close.',
        };
    }
}

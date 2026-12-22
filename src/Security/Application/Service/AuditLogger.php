<?php

namespace App\Security\Application\Service;

use App\Security\Domain\Entity\JournalAudit;
use App\Security\Domain\Entity\Utilisateur;
use App\Security\Domain\Repository\JournalAuditRepositoryInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Inscrit chaque action sensible au journal d'audit (utilisateur, poste, objet concerné).
 */
class AuditLogger
{
    public function __construct(
        private readonly JournalAuditRepositoryInterface $journal,
        private readonly Security $security,
        private readonly RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<string, mixed> $details
     */
    public function log(string $action, ?string $objetType = null, int|string|null $objetRef = null, array $details = [], ?string $utilisateur = null): void
    {
        $acteur = $utilisateur ?? ($this->security->getUser() instanceof Utilisateur ? $this->security->getUser()->getEmail() : null);

        $this->journal->save(new JournalAudit(
            $acteur,
            $action,
            $objetType,
            $objetRef !== null ? (string) $objetRef : null,
            $this->requestStack->getCurrentRequest()?->getClientIp(),
            $details,
        ));
    }
}

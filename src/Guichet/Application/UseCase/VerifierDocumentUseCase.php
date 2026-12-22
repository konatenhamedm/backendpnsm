<?php

namespace App\Guichet\Application\UseCase;

use App\Courrier\Domain\Entity\Courrier;
use App\Document\Domain\Entity\Attestation;
use App\Document\Domain\Entity\BonCommande;
use App\Document\Domain\Entity\NoteService;
use App\Mission\Domain\Entity\Mission;
use App\Shared\Domain\Exception\NotFoundException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Authenticité d'un document signé : le QR code imprimé mène ici. Ne dévoile que type, référence, signataire et date.
 */
class VerifierDocumentUseCase
{
    private const DOCUMENTS = [
        Courrier::class => 'Courrier signé',
        Mission::class => 'Ordre de mission',
        NoteService::class => 'Note de service',
        Attestation::class => 'Attestation',
        BonCommande::class => 'Bon de commande',
    ];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @return array{authentique: true, type: string, reference: string, signataire: ?string, signeAt: ?string}
     */
    public function execute(string $code): array
    {
        $code = strtoupper(trim($code));
        foreach (self::DOCUMENTS as $classe => $type) {
            $document = $this->em->getRepository($classe)->findOneBy(['codeVerification' => $code]);
            if ($document !== null) {
                return ['authentique' => true, 'type' => $type, 'reference' => $document->getReference(), 'signataire' => $document->getSignePar()?->getNomComplet(), 'signeAt' => $document->getSigneAt()?->format(\DATE_ATOM)];
            }
        }

        throw new NotFoundException('Document', $code);
    }
}

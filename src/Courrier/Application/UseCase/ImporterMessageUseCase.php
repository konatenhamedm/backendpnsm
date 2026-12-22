<?php

namespace App\Courrier\Application\UseCase;

use App\Courrier\Application\DTO\CourrierDetailResponse;
use App\Courrier\Application\DTO\EnregistrerCourrierRequest;
use App\Courrier\Application\DTO\ImporterMessageRequest;
use App\Courrier\Application\Service\VisibiliteService;
use App\Courrier\Domain\Entity\CourrierPiece;
use App\Courrier\Domain\Enum\SourceCourrier;
use App\Courrier\Domain\Enum\TypeCourrier;
use App\Courrier\Domain\Repository\CourrierPieceRepositoryInterface;
use App\Courrier\Domain\Repository\CourrierRepositoryInterface;
use App\Edition\Application\Service\PdfService;
use App\Fichier\Application\Service\FichierService;
use App\Fichier\Domain\Repository\FichierRepositoryInterface;
use App\Security\Domain\Entity\Utilisateur;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Importe un e-mail ou un message WhatsApp comme courrier arrivé : le message est figé en PDF (preuve de ce qui a été reçu),
 * puis enregistré comme n'importe quel arrivé, avec ses pièces jointes.
 */
class ImporterMessageUseCase
{
    public function __construct(
        private readonly EnregistrerCourrierUseCase $enregistrer,
        private readonly PdfService $pdf,
        private readonly FichierService $fichiersService,
        private readonly FichierRepositoryInterface $fichiers,
        private readonly CourrierRepositoryInterface $courriers,
        private readonly CourrierPieceRepositoryInterface $pieces,
        private readonly VisibiliteService $visibilite,
    ) {
    }

    public function execute(ImporterMessageRequest $d, Utilisateur $acteur): CourrierDetailResponse
    {
        $email = $d->canal === 'EMAIL';
        $scan = $this->figer($d, $email);
        $detail = $this->enregistrer->execute(new EnregistrerCourrierRequest(
            type: TypeCourrier::LETTRE,
            source: $email ? SourceCourrier::EMAIL : SourceCourrier::WHATSAPP,
            priorite: $d->priorite, confidentiel: $d->confidentiel, objet: $d->objet, expediteur: $d->expediteur,
            referenceExterne: $d->referenceExterne, dateOrigine: $d->dateMessage?->setTimezone(new \DateTimeZone(date_default_timezone_get()))->setTime(0, 0),
            nombrePieces: 1 + count($d->pieces), fichierId: (string) $scan->getUuid(),
        ), $acteur);

        if ($d->pieces) {
            $courrier = $this->courriers->getVisible($detail->courrier->id, $this->visibilite->pour($acteur));
            foreach (array_values(array_unique($d->pieces)) as $uuid) {
                $fichier = $this->fichiers->getByUuid($uuid);
                $this->pieces->save(new CourrierPiece($courrier, $fichier, mb_substr($fichier->getNomOriginal(), 0, 150), $this->pieces->derniereVersion($courrier, mb_substr($fichier->getNomOriginal(), 0, 150)) + 1, null, $acteur));
            }
        }

        return $detail;
    }

    private function figer(ImporterMessageRequest $d, bool $email): \App\Fichier\Domain\Entity\Fichier
    {
        $h = static fn (?string $t): string => htmlspecialchars((string) $t, \ENT_QUOTES);
        $canal = $email ? 'E-mail' : 'Message WhatsApp';
        $date = $d->dateMessage?->format('d/m/Y à H:i') ?? '—';
        $lignes = [[$email ? 'De' : 'Expéditeur', $d->expediteur], [$email ? 'À' : 'Reçu sur', $d->destinataire ?? '—'], ['Date du message', $date], ['Objet', $d->objet]];
        $entetes = implode('', array_map(static fn (array $l) => sprintf('<tr><td class="k">%s</td><td>%s</td></tr>', $l[0], htmlspecialchars((string) $l[1], \ENT_QUOTES)), $lignes));
        $html = sprintf(
            '<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans;font-size:12px;color:#111}h1{font-size:15px;color:#0b3d22;border-bottom:2px solid #f08c1e;padding-bottom:6px}.k{width:110px;color:#555;font-weight:bold}td{padding:3px 0;vertical-align:top}.corps{margin-top:18px;border:1px solid #ddd;padding:14px;line-height:1.5}.pied{margin-top:20px;font-size:10px;color:#777}</style></head><body><h1>%s reçu — copie conforme</h1><table>%s</table><div class="corps">%s</div><p class="pied">Importé dans PNSM 360 le %s. Texte reproduit tel que reçu.</p></body></html>',
            $canal, $entetes, nl2br($h($d->corps)), (new \DateTimeImmutable())->format('d/m/Y à H:i'),
        );
        $tmp = tempnam(sys_get_temp_dir(), 'imp');
        file_put_contents($tmp, $this->pdf->pdf($html));

        return $this->fichiersService->enregistrer(new UploadedFile($tmp, sprintf('%s-%s.pdf', $email ? 'email' : 'whatsapp', date('Ymd-His')), 'application/pdf', null, true));
    }
}

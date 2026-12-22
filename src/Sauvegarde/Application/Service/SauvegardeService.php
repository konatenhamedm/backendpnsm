<?php

namespace App\Sauvegarde\Application\Service;

use App\Parametrage\Application\Service\ParametreCle;
use App\Parametrage\Application\Service\ParametreService;
use App\Shared\Domain\Exception\DomainException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Sauvegarde de la base (pg_dump, format compressé) et des fichiers déposés (archive tar.gz).
 * Une sauvegarde = un dossier daté contenant base.dump, fichiers.tar.gz et manifeste.json (taille et empreinte de chaque pièce).
 * Le mot de passe de la base n'est transmis au programme de sauvegarde que par son environnement, jamais en ligne de commande.
 */
class SauvegardeService
{
    private const MINIMUM_GARDE = 3;

    public function __construct(
        private readonly ParametreService $parametres,
        #[Autowire('%env(default:backup_dir_defaut:BACKUP_DIR)%')] private readonly string $dossier,
        #[Autowire('%env(DATABASE_URL)%')] private readonly string $urlBase,
        #[Autowire('%kernel.project_dir%/var/storage')] private readonly string $fichiers,
        #[Autowire('%env(PG_DUMP_BIN)%')] private readonly string $pgDump,
    ) {
    }

    /**
     * @return array<string, mixed> manifeste de la sauvegarde créée
     */
    public function sauvegarder(): array
    {
        $racine = $this->racine();
        $nom = (new \DateTimeImmutable())->format('Ymd_His');
        $cible = $racine . '/' . $nom;
        @mkdir($cible, 0700) || is_dir($cible) || throw new DomainException('Impossible de créer le dossier de sauvegarde.', 500);

        try {
            $this->dumpBase($cible . '/base.dump');
            $this->archiverFichiers($cible . '/fichiers.tar.gz');
        } catch (\Throwable $e) {
            $this->supprimer($cible); // pas de sauvegarde à moitié faite qui ferait croire que tout va bien
            throw $e;
        }

        $manifeste = ['nom' => $nom, 'creeLe' => (new \DateTimeImmutable())->format(\DATE_ATOM), 'pieces' => []];
        foreach (['base.dump', 'fichiers.tar.gz'] as $piece) {
            chmod($cible . '/' . $piece, 0600);
            $manifeste['pieces'][$piece] = ['taille' => filesize($cible . '/' . $piece), 'sha256' => hash_file('sha256', $cible . '/' . $piece)];
        }
        file_put_contents($cible . '/manifeste.json', json_encode($manifeste, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE));
        chmod($cible . '/manifeste.json', 0600);
        $manifeste['supprimees'] = $this->purger();

        return $manifeste;
    }

    /**
     * @return list<array<string, mixed>> de la plus récente à la plus ancienne
     */
    public function lister(): array
    {
        $liste = [];
        foreach (glob($this->racine() . '/*/manifeste.json') ?: [] as $f) {
            $m = json_decode((string) file_get_contents($f), true);
            if (\is_array($m)) {
                $m['taille'] = array_sum(array_column($m['pieces'] ?? [], 'taille'));
                $liste[] = $m;
            }
        }
        usort($liste, static fn (array $a, array $b) => strcmp($b['nom'], $a['nom']));

        return $liste;
    }

    /**
     * Vérifie qu'une sauvegarde est intacte (empreintes) : une sauvegarde jamais relue ne vaut rien.
     *
     * @return array{intacte: bool, pieces: array<string, bool>}
     */
    public function verifier(string $nom): array
    {
        preg_match('/^\d{8}_\d{6}$/', $nom) || throw new DomainException('Nom de sauvegarde invalide.', 422);
        $dossier = $this->racine() . '/' . $nom;
        $m = json_decode((string) @file_get_contents($dossier . '/manifeste.json'), true) ?: throw new DomainException('Sauvegarde introuvable.', 404);
        $pieces = [];
        foreach ($m['pieces'] as $piece => $infos) {
            $pieces[$piece] = is_file($dossier . '/' . $piece) && hash_file('sha256', $dossier . '/' . $piece) === $infos['sha256'];
        }

        return ['intacte' => !\in_array(false, $pieces, true), 'pieces' => $pieces];
    }

    /** Supprime les sauvegardes plus vieilles que la durée de conservation, en gardant toujours les trois dernières. */
    private function purger(): int
    {
        $jours = max(1, $this->parametres->getInt(ParametreCle::SAUVEGARDE_CONSERVATION_JOURS));
        $limite = (new \DateTimeImmutable())->modify(sprintf('-%d days', $jours))->format('Ymd_His');
        $supprimees = 0;
        foreach (array_slice($this->lister(), self::MINIMUM_GARDE) as $m) {
            if ($m['nom'] < $limite) {
                $this->supprimer($this->racine() . '/' . $m['nom']);
                ++$supprimees;
            }
        }

        return $supprimees;
    }

    private function dumpBase(string $fichier): void
    {
        $u = parse_url($this->urlBase) ?: throw new DomainException('Adresse de base de données illisible.', 500);
        $nomBase = ltrim($u['path'] ?? '', '/');
        $this->executer([$this->pgDump, '--format=custom', '--no-owner', '--host=' . ($u['host'] ?? 'localhost'), '--port=' . ($u['port'] ?? 5432), '--username=' . rawurldecode($u['user'] ?? ''), '--file=' . $fichier, $nomBase],
            ['PGPASSWORD' => rawurldecode($u['pass'] ?? '')] + getenv(), 'la base de données');
        (is_file($fichier) && filesize($fichier) > 0) || throw new DomainException('La sauvegarde de la base est vide.', 500);
    }

    private function archiverFichiers(string $archive): void
    {
        is_dir($this->fichiers) || @mkdir($this->fichiers, 0700, true);
        $this->executer(['tar', '-czf', $archive, '-C', $this->fichiers, '.'], null, 'les fichiers déposés');
    }

    /**
     * @param list<string> $commande
     * @param array<string, string>|null $env
     */
    private function executer(array $commande, ?array $env, string $quoi): void
    {
        $p = proc_open($commande, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubes, null, $env);
        \is_resource($p) || throw new DomainException(sprintf('Impossible de lancer la sauvegarde de %s (programme « %s » introuvable ?).', $quoi, $commande[0]), 500);
        stream_get_contents($tubes[1]);
        $erreur = stream_get_contents($tubes[2]);
        if (proc_close($p) !== 0) {
            // Le message de l'outil peut citer l'hôte ou l'utilisateur : on ne le renvoie pas à l'écran.
            error_log(sprintf('Sauvegarde de %s en échec : %s', $quoi, trim((string) $erreur)));
            $version = str_contains((string) $erreur, 'version mismatch') ? ' Le programme pg_dump n\'a pas la même version que le serveur PostgreSQL : renseignez PG_DUMP_BIN.' : ' Voir le journal du serveur.';
            throw new DomainException(sprintf('La sauvegarde de %s a échoué.%s', $quoi, $version), 500);
        }
    }

    private function racine(): string
    {
        $racine = $this->dossier;
        is_dir($racine) || @mkdir($racine, 0700, true) || throw new DomainException('Le dossier de sauvegarde est inaccessible.', 500);

        return rtrim($racine, '/');
    }

    private function supprimer(string $dossier): void
    {
        foreach (glob($dossier . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($dossier);
    }
}

<?php

namespace App\Shared\UI\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:charger-donnees-demo', description: 'Remplace le contenu de la base par le jeu de données de démonstration (fixtures/donnees_demo.sql).')]
class ChargerDonneesDemoCommand extends Command
{
    private const TOUTES_LES_ACTIONS = '["L","C","T","I","V","S","A","P"]';

    public function __construct(private readonly Connection $db, #[Autowire('%kernel.project_dir%/fixtures/donnees_demo.sql')] private readonly string $fichier)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('oui', null, InputOption::VALUE_NONE, 'Ne demande pas de confirmation.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (!is_file($this->fichier)) {
            $io->error('Fichier de données introuvable : ' . $this->fichier);

            return Command::FAILURE;
        }
        if (!$input->getOption('oui') && !$io->confirm('Toutes les données actuelles de la base seront EFFACÉES puis remplacées. Continuer ?', false)) {
            $io->warning('Annulé, rien n\'a été modifié.');

            return Command::SUCCESS;
        }

        $tables = $this->db->fetchFirstColumn("SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename <> 'doctrine_migration_versions'");
        $this->db->transactional(function (Connection $c) use ($tables): void {
            $c->executeStatement('TRUNCATE TABLE ' . implode(', ', array_map(static fn (string $t) => '"' . $t . '"', $tables)) . ' RESTART IDENTITY CASCADE');
            $c->executeStatement((string) file_get_contents($this->fichier));
            // L'administrateur a toujours toutes les permissions sur tous les modules.
            $c->executeStatement("UPDATE role_permission SET actions = :a WHERE role_id = (SELECT id FROM role WHERE code = 'ADMIN')", ['a' => self::TOUTES_LES_ACTIONS]);
        });

        $io->success(sprintf('Données de démonstration chargées (%d comptes). Mot de passe des comptes : Pnsm360!demo', (int) $this->db->fetchOne('SELECT COUNT(*) FROM utilisateur')));

        return Command::SUCCESS;
    }
}

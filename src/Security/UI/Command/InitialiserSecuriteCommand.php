<?php

namespace App\Security\UI\Command;

use App\Parametrage\Application\Service\ParametreService;
use App\Parametrage\Application\Service\ReferentielService;
use App\Security\Application\Service\SecuritySeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:initialiser', description: 'Charge les référentiels de base : rôles, modules, matrice des permissions et paramètres.')]
class InitialiserSecuriteCommand extends Command
{
    public function __construct(private readonly SecuritySeeder $seeder, private readonly ParametreService $parametres, private readonly ReferentielService $referentiels)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('reinitialiser-matrice', null, InputOption::VALUE_NONE, 'Écrase la matrice des permissions avec ses valeurs par défaut.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $cases = $this->seeder->initialiser((bool) $input->getOption('reinitialiser-matrice'));
        $parametres = $this->parametres->initialiser() + $this->referentiels->initialiser();

        $io->success(sprintf('%d case(s) de la matrice et %d paramètre(s) ou valeur(s) de référentiel créés ou remis à zéro.', $cases, $parametres));

        return Command::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Tool\Practice\Command;

use App\Tool\Practice\Import\ImportException;
use App\Tool\Practice\Import\PracticeImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Wie POST /api/practice/import, aber aus einer Datei (lokal ausprobieren). Ohne --apply nur Vorschau. */
#[AsCommand(name: 'app:practice:import', description: 'Praxis-IT-Liste (YAML) abgleichen, ohne --apply nur Vorschau')]
final class ImportCommand extends Command
{
    public function __construct(private readonly PracticeImporter $importer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'YAML-Datei, - für stdin')
            ->addOption('apply', null, InputOption::VALUE_NONE, 'Änderungen übernehmen');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');
        $yaml = '-' === $file ? stream_get_contents(\STDIN) : @file_get_contents($file);
        if (false === $yaml) {
            $io->error('Datei nicht lesbar: '.$file);

            return Command::FAILURE;
        }
        try {
            $result = $this->importer->run($yaml, (bool) $input->getOption('apply'));
        } catch (ImportException $e) {
            $io->error($e->errors);

            return Command::FAILURE;
        }
        $io->writeln($result->summary());

        return Command::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Tool\Practice\Command;

use App\Tool\Practice\Export\PracticeExporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** Wie GET /api/practice/export, Ausgabe auf stdout. */
#[AsCommand(name: 'app:practice:export', description: 'Antworten der Praxis-IT-Liste als Markdown oder JSON ausgeben')]
final class ExportCommand extends Command
{
    public function __construct(private readonly PracticeExporter $exporter)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('format', null, InputOption::VALUE_REQUIRED, 'md oder json', 'md');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->write('json' === $input->getOption('format')
            ? json_encode($this->exporter->data(), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR)."\n"
            : $this->exporter->markdown(), false, OutputInterface::OUTPUT_RAW);

        return Command::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Command;

use App\Tool\Shellcraft\Content\ContentValidator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:shellcraft:validate',
    description: 'Prüft die Shellcraft-Inhalte in content/shellcraft/ (Schema, IDs, Regeln, Musterlösungen).',
)]
final class ValidateContentCommand extends Command
{
    public function __construct(private readonly ContentValidator $validator)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $result = $this->validator->validate();

        if ([] !== $result['errors']) {
            $io->error(\sprintf('%d Fehler in den Shellcraft-Inhalten', \count($result['errors'])));
            $io->listing($result['errors']);

            return Command::FAILURE;
        }

        $io->success(\sprintf('Alles in Ordnung: %d Module, %d Lektionen, %d Aufgaben.', $result['modules'], $result['lessons'], $result['exercises']));

        return Command::SUCCESS;
    }
}

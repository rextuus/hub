<?php

declare(strict_types=1);

namespace App\Tool\Practice\Command;

use App\Tool\Practice\Entity\PracticeApiToken;
use App\Tool\Practice\Repository\PracticeApiTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Neuer API-Token für die Skripte in praxis-security. Gespeichert wird nur der Hash; der Token erscheint genau einmal.
 *
 *   app:practice:token                   Sync-Token (scripts/inhaber-sync.sh → secrets/hub-token)
 *   app:practice:token --scope=backup    Backup-Token (scripts/backup.sh → secrets/hub-backup-token)
 *
 * Standard: alle bisherigen Tokens desselben Bereichs werden ungültig (--keep-others lässt sie aktiv).
 * --revoke-all sperrt nur (im gewählten Bereich).
 */
#[AsCommand(name: 'app:practice:token', description: 'API-Token für /api/practice erzeugen bzw. sperren')]
final class CreateApiTokenCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PracticeApiTokenRepository $tokens,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::OPTIONAL, 'Wofür, z. B. „laptop“', 'laptop')
            ->addOption('scope', null, InputOption::VALUE_REQUIRED, 'sync oder backup', PracticeApiToken::SCOPE_SYNC)
            ->addOption('keep-others', null, InputOption::VALUE_NONE, 'Bisherige Tokens aktiv lassen')
            ->addOption('revoke-all', null, InputOption::VALUE_NONE, 'Nur alle Tokens sperren, keinen neuen erzeugen');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $scope = (string) $input->getOption('scope');
        if (!\in_array($scope, PracticeApiToken::SCOPES, true)) {
            $io->error('--scope muss sync oder backup sein.');

            return Command::FAILURE;
        }
        $now = $this->clock->now();
        $revoked = 0;
        if (!$input->getOption('keep-others') || $input->getOption('revoke-all')) {
            foreach ($this->tokens->findActive($scope) as $old) {
                $old->revoke($now);
                ++$revoked;
            }
        }
        if ($input->getOption('revoke-all')) {
            $this->em->flush();
            $io->success(\sprintf('%d %s-Token(s) gesperrt.', $revoked, $scope));

            return Command::SUCCESS;
        }

        $plain = PracticeApiToken::generate();
        $this->em->persist(new PracticeApiToken(mb_substr((string) $input->getArgument('name'), 0, 80), $plain, $now, $scope));
        $this->em->flush();

        $io->success(\sprintf('Neuer %s-Token angelegt, %d bisherige(r) gesperrt.', $scope, $revoked));
        $io->writeln(\sprintf('Token (wird nicht wieder angezeigt, in praxis-security/secrets/%s ablegen, chmod 600):', PracticeApiToken::SCOPE_BACKUP === $scope ? 'hub-backup-token' : 'hub-token'));
        $io->writeln($plain);

        return Command::SUCCESS;
    }
}

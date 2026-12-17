<?php

declare(strict_types=1);

namespace App\Tool\Practice\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tool\Practice\Controller\PracticeController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Konto für die Praxisinhaber (ROLE_PRACTICE), auch ein gemeinsames für beide. Nicht über die offene Registrierung.
 * Die Adresse steht bewusst nicht im Code (Repo ist öffentlich), sondern kommt als Argument:
 *
 *   bin/console app:practice:create-user <email> --generate
 *
 * --generate erzeugt ein sicheres, gut abtippbares Passwort (4 × 5 Zeichen, ca. 117 Bit) und zeigt es einmal an –
 * auch für ein vorhandenes Konto (setzt dann ein neues). Ohne --generate wird es verdeckt abgefragt (nicht in der
 * Shell-History). Ein vorhandenes Konto ohne --generate/--reset-password bekommt nur die Rolle dazu.
 */
#[AsCommand(name: 'app:practice:create-user', description: 'Konto für die Praxis-IT-Liste anlegen oder freischalten')]
final class CreatePracticeUserCommand extends Command
{
    private const int MIN_PASSWORD_LENGTH = 12;
    /** Ohne leicht verwechselbare Zeichen (0/O, 1/l/I), damit man es vom Bildschirm abtippen kann. */
    private const string ALPHABET = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'E-Mail-Adresse (Anmeldename)')
            ->addArgument('name', InputArgument::OPTIONAL, 'Anzeigename im Verlauf (Vorname, bei einem gemeinsamen Konto z. B. „Praxis“)', 'Praxis')
            ->addOption('generate', null, InputOption::VALUE_NONE, 'Zufälliges Passwort erzeugen und einmal anzeigen')
            ->addOption('reset-password', null, InputOption::VALUE_NONE, 'Bei vorhandenem Konto das Passwort neu setzen');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower(trim((string) $input->getArgument('email')));
        $user = $this->users->findOneBy(['email' => $email]);
        $new = null === $user;
        $user ??= (new User())->setEmail($email)->setCreatedAt($this->clock->now());
        if ($new) {
            $user->setDisplayName((string) $input->getArgument('name'));
        }
        $user->setRoles(array_values(array_unique([...array_diff($user->getRoles(), ['ROLE_USER']), PracticeController::ROLE])));

        $password = null;
        if ($new || $input->getOption('reset-password') || $input->getOption('generate')) {
            if ($input->getOption('generate')) {
                $password = self::generatePassword();
            } else {
                $password = (string) $io->askHidden('Passwort (mind. '.self::MIN_PASSWORD_LENGTH.' Zeichen)', function (?string $value): string {
                    if (mb_strlen((string) $value) < self::MIN_PASSWORD_LENGTH) {
                        throw new \RuntimeException('Zu kurz.');
                    }

                    return (string) $value;
                });
            }
            $user->setPassword($this->hasher->hashPassword($user, $password));
        }

        $violations = $this->validator->validate($user);
        if (\count($violations) > 0) {
            foreach ($violations as $violation) {
                $io->error($violation->getPropertyPath().': '.$violation->getMessage());
            }

            return Command::FAILURE;
        }
        $this->em->persist($user);
        $this->em->flush();

        $io->success(\sprintf('%s %s, Rollen: %s', $new ? 'Angelegt:' : 'Aktualisiert:', $email, implode(', ', $user->getRoles())));
        if (null !== $password && $input->getOption('generate')) {
            $io->writeln([
                'Anmeldung:  '.$email,
                'Passwort:   <info>'.$password.'</info>',
                '',
                'Wird nicht wieder angezeigt: jetzt in den Passwortmanager übernehmen und den Inhabern persönlich geben.',
            ]);
        }

        return Command::SUCCESS;
    }

    /** 4 Gruppen à 5 Zeichen aus 57 Zeichen, mit Bindestrichen: log2(57) × 20 ≈ 117 Bit. */
    public static function generatePassword(): string
    {
        $groups = [];
        for ($g = 0; $g < 4; ++$g) {
            $group = '';
            for ($i = 0; $i < 5; ++$i) {
                $group .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
            }
            $groups[] = $group;
        }

        return implode('-', $groups);
    }
}

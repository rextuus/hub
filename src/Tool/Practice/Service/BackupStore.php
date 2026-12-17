<?php

declare(strict_types=1);

namespace App\Tool\Practice\Service;

use App\Tool\Practice\Entity\PracticeBackup;
use App\Tool\Practice\Entity\PracticeBackupData;
use App\Tool\Practice\Repository\PracticeBackupRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Nimmt verschlüsselte Sicherungen an und räumt danach nach BackupRetention auf. Angenommen wird nur, was wie eine
 * age-Datei beginnt: So landet auch aus Versehen nie ein unverschlüsseltes Archiv auf dem Server.
 */
final readonly class BackupStore
{
    public const int MAX_BYTES = 20 * 1024 * 1024;
    /** Kopfzeile jeder age-Datei (binär; die ASCII-Armor-Variante beginnt mit -----BEGIN AGE ENCRYPTED FILE-----). */
    public const string AGE_HEADER = "age-encryption.org/v1\n";

    public function __construct(
        private EntityManagerInterface $em,
        private PracticeBackupRepository $backups,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array{backup: PracticeBackup, pruned: int}
     *
     * @throws \InvalidArgumentException mit einer Meldung für das Skript
     */
    public function store(string $data, ?string $claimedSha256): array
    {
        if ('' === $data) {
            throw new \InvalidArgumentException('Leerer Inhalt.');
        }
        if (\strlen($data) > self::MAX_BYTES) {
            throw new \InvalidArgumentException(\sprintf('Zu groß (höchstens %d MB).', self::MAX_BYTES / 1024 / 1024));
        }
        if (!str_starts_with($data, self::AGE_HEADER)) {
            throw new \InvalidArgumentException('Das ist keine age-verschlüsselte Datei. Unverschlüsselte Sicherungen werden nicht angenommen.');
        }
        $sha256 = hash('sha256', $data);
        if (null === $claimedSha256 || !hash_equals($sha256, strtolower($claimedSha256))) {
            throw new \InvalidArgumentException('Prüfsumme (X-Content-SHA256) fehlt oder passt nicht, die Übertragung war unvollständig.');
        }

        $backup = new PracticeBackup($this->clock->now(), \strlen($data), $sha256);
        $this->em->persist($backup);
        $this->em->persist(new PracticeBackupData($backup, $data));
        $this->em->flush();

        return ['backup' => $backup, 'pruned' => $this->prune()];
    }

    /** Löscht, was nach BackupRetention nicht mehr gebraucht wird. */
    public function prune(): int
    {
        $all = [];
        foreach ($this->backups->findNewestFirst() as $backup) {
            $all[(int) $backup->getId()] = $backup->getCreatedAt();
        }
        $drop = array_values(array_diff(array_keys($all), BackupRetention::keep($all)));
        if ([] === $drop) {
            return 0;
        }
        // Daten zuerst (auch ohne ON DELETE CASCADE sauber), dann die Einträge.
        $this->em->createQuery('DELETE FROM '.PracticeBackupData::class.' d WHERE IDENTITY(d.backup) IN (:ids)')->setParameter('ids', $drop)->execute();
        $this->em->createQuery('DELETE FROM '.PracticeBackup::class.' b WHERE b.id IN (:ids)')->setParameter('ids', $drop)->execute();

        return \count($drop);
    }
}

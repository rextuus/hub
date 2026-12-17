<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use App\Tool\Practice\Service\BackupRetention;
use PHPUnit\Framework\TestCase;

final class BackupRetentionTest extends TestCase
{
    public function testKeepsNewestPerDayAndMonth(): void
    {
        $backups = [];
        $id = 0;
        // 400 Tage lang täglich zwei Sicherungen (8 und 20 Uhr)
        $start = new \DateTimeImmutable('2025-01-01 08:00');
        for ($d = 0; $d < 400; ++$d) {
            $backups[++$id] = $start->modify("+$d days");
            $backups[++$id] = $start->modify("+$d days 12 hours");
        }
        $keep = BackupRetention::keep($backups);
        $kept = array_map(static fn (int $i): string => $backups[$i]->format('Y-m-d H:i'), $keep);

        // 3 neueste + 14 Tage (je die 20-Uhr-Sicherung, die neueste ist schon dabei) + 12 Monate, teils überlappend
        self::assertContains('2026-02-04 20:00', $kept); // neueste
        self::assertContains('2026-02-04 08:00', $kept); // unter den 3 neuesten
        self::assertContains('2026-01-22 20:00', $kept); // 14. Tag
        self::assertNotContains('2026-01-21 20:00', $kept);
        self::assertContains('2025-03-31 20:00', $kept); // Monatsletzte, 12. Monat
        self::assertNotContains('2025-02-28 20:00', $kept);
        self::assertLessThanOrEqual(BackupRetention::KEEP_NEWEST + BackupRetention::KEEP_DAYS + BackupRetention::KEEP_MONTHS, \count($keep));
    }

    public function testFloodingOneDayKeepsOlderDays(): void
    {
        $backups = [1 => new \DateTimeImmutable('2026-12-01 20:00'), 2 => new \DateTimeImmutable('2026-12-02 20:00')];
        for ($i = 3; $i < 500; ++$i) {
            $backups[$i] = new \DateTimeImmutable('2026-12-03 10:00')->modify("+$i seconds");
        }
        $keep = BackupRetention::keep($backups);
        self::assertContains(1, $keep);
        self::assertContains(2, $keep);
        self::assertCount(5, $keep); // 3 neueste vom 03.12. + die beiden Vortage
    }
}

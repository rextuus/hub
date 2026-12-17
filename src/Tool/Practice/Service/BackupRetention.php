<?php

declare(strict_types=1);

namespace App\Tool\Practice\Service;

/**
 * Welche Sicherungen bleiben: immer die 3 neuesten, je Kalendertag die neueste für die letzten 14 Tage mit Sicherung,
 * je Kalendermonat die neueste für die letzten 12 Monate mit Sicherung. Gelöscht wird nur hier, nie über die API.
 *
 * Auch wer den Backup-Token hat und massenhaft hochlädt, verdrängt so höchstens die Stände desselben Tages, nicht
 * die älteren Tage und Monate.
 */
final class BackupRetention
{
    public const int KEEP_NEWEST = 3;
    public const int KEEP_DAYS = 14;
    public const int KEEP_MONTHS = 12;

    /**
     * @param array<int, \DateTimeImmutable> $backups id => Zeitpunkt
     *
     * @return list<int> zu behaltende ids
     */
    public static function keep(array $backups): array
    {
        arsort($backups); // neueste zuerst
        $keep = \array_slice(array_keys($backups), 0, self::KEEP_NEWEST);
        $days = [];
        $months = [];
        foreach ($backups as $id => $at) {
            $day = $at->format('Y-m-d');
            if (!isset($days[$day]) && \count($days) < self::KEEP_DAYS) {
                $days[$day] = $id;
            }
            $month = $at->format('Y-m');
            if (!isset($months[$month]) && \count($months) < self::KEEP_MONTHS) {
                $months[$month] = $id;
            }
        }
        $keep = array_values(array_unique([...$keep, ...array_values($days), ...array_values($months)]));
        sort($keep);

        return $keep;
    }
}

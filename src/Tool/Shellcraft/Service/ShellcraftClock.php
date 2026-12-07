<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Service;

use Psr\Clock\ClockInterface;

/**
 * Zeit in Shellcraft: alles nach Europe/Berlin (Streak, Tagesziel, Wochen-Rangliste ab Montag 0 Uhr).
 * Gespeichert wird ebenfalls in Berliner Zeit, damit Vergleiche in der DB ohne Umrechnung stimmen.
 */
final readonly class ShellcraftClock
{
    public const string TIMEZONE = 'Europe/Berlin';

    public function __construct(private ClockInterface $clock)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone(new \DateTimeZone(self::TIMEZONE));
    }

    /** Heute, 0 Uhr. */
    public function today(): \DateTimeImmutable
    {
        return $this->now()->setTime(0, 0);
    }

    /** Montag dieser Woche, 0 Uhr. */
    public function weekStart(): \DateTimeImmutable
    {
        return $this->today()->modify('monday this week');
    }

    /** ISO-Woche wie „2026-W49“. */
    public function isoWeek(\DateTimeImmutable $day): string
    {
        return $day->format('o-\WW');
    }
}

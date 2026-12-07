<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Service;

/**
 * Level aus XP: Level n beginnt bei 50·n·(n−1) XP (0, 100, 300, 600, 1000, 1500 …), jedes Level braucht also
 * 100 XP mehr als das vorige. Die Titel passen zum Thema; ab Level 8 ist man „Root“.
 */
final class Leveling
{
    public const array TITLES = [
        1 => 'Newbie',
        2 => 'Prompt-Tipper',
        3 => 'Pipe-Lehrling',
        4 => 'Grep-Geselle',
        5 => 'Skript-Schmied',
        6 => 'Container-Kapitän',
        7 => 'Netzwerk-Navigator',
        8 => 'Root',
    ];

    public static function floor(int $level): int
    {
        return 50 * $level * ($level - 1);
    }

    /** @return array{level: int, title: string, xp: int, floor: int, next: int, percent: int, toNext: int, nextTitle: string} */
    public static function forXp(int $xp): array
    {
        $level = 1;
        while (self::floor($level + 1) <= $xp) {
            ++$level;
        }
        $floor = self::floor($level);
        $next = self::floor($level + 1);

        return [
            'level' => $level,
            'title' => self::title($level),
            'xp' => $xp,
            'floor' => $floor,
            'next' => $next,
            'percent' => (int) floor(100 * ($xp - $floor) / ($next - $floor)),
            'toNext' => $next - $xp,
            'nextTitle' => self::title($level + 1),
        ];
    }

    public static function title(int $level): string
    {
        return self::TITLES[min($level, 8)];
    }
}

<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Service;

use App\Entity\User;
use App\Tool\Shellcraft\Repository\ShellcraftAttemptRepository;
use App\Tool\Shellcraft\Repository\ShellcraftProfileRepository;

/**
 * Rangliste unter Hub-Benutzern: „Woche“ (XP seit Montag 0 Uhr) oder „Gesamt“. Gezeigt werden nur
 * Anzeigename, XP und Streak – nie die E-Mail. Wer showOnLeaderboard abschaltet, taucht nicht auf (sieht aber
 * sich selbst weiter, ohne Platz).
 */
final readonly class LeaderboardService
{
    private const array COLORS = ['#3fb950', '#6cb8b4', '#d48a84', '#7ea6d6', '#a596cf', '#c9b27a', '#c591ad', '#93bd9a', '#b0a8c8', '#8fb3cf'];

    public function __construct(
        private ShellcraftProfileRepository $profiles,
        private ShellcraftAttemptRepository $attempts,
        private ProgressService $progress,
        private ShellcraftClock $clock,
    ) {
    }

    /**
     * @return array{rows: list<array<string, mixed>>, me: array<string, mixed>|null, meHidden: bool, gapToNext: int|null}
     */
    public function board(User $me, string $scope, int $limit = 10): array
    {
        $profiles = $this->profiles->findForLeaderboard();
        $weekly = 'week' === $scope ? $this->attempts->xpByUserSince($this->clock->weekStart()) : null;

        $entries = [];
        foreach ($profiles as $profile) {
            $uid = (int) $profile->getUser()->getId();
            $xp = null === $weekly ? $profile->getXp() : ($weekly[$uid] ?? 0);
            $isMe = $uid === $me->getId();
            if (0 === $xp && !$isMe) {
                continue;
            }
            $entries[] = [
                'uid' => $uid,
                'name' => $profile->getUser()->getPublicName(),
                'initials' => self::initials($profile->getUser()->getPublicName()),
                'color' => self::COLORS[$uid % \count(self::COLORS)],
                'xp' => $xp,
                'streak' => $this->progress->currentStreak($profile),
                'level' => Leveling::forXp($profile->getXp())['level'],
                'isMe' => $isMe,
            ];
        }
        usort($entries, static fn (array $a, array $b): int => [$b['xp'], $a['name']] <=> [$a['xp'], $b['name']]);

        $rank = 0;
        $previousXp = null;
        foreach ($entries as $i => &$entry) {
            if ($entry['xp'] !== $previousXp) {
                $rank = $i + 1;
                $previousXp = $entry['xp'];
            }
            $entry['rank'] = $rank;
        }
        unset($entry);

        $mine = null;
        $gap = null;
        foreach ($entries as $i => $entry) {
            if ($entry['isMe']) {
                $mine = $entry;
                for ($j = $i - 1; $j >= 0; --$j) {
                    if ($entries[$j]['xp'] > $entry['xp']) {
                        $gap = $entries[$j]['xp'] - $entry['xp'] + 1;
                        break;
                    }
                }
            }
        }

        return [
            'rows' => \array_slice($entries, 0, $limit),
            'me' => null !== $mine && $mine['rank'] > $limit ? $mine : null,
            'meHidden' => null === $mine,
            'gapToNext' => $gap,
        ];
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/[\s._-]+/u', trim($name), -1, \PREG_SPLIT_NO_EMPTY) ?: [$name];
        $initials = mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '');

        return mb_strtoupper($initials);
    }
}

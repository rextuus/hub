<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Service;

use App\Entity\User;
use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Entity\ShellcraftCard;
use App\Tool\Shellcraft\Repository\ShellcraftAttemptRepository;
use App\Tool\Shellcraft\Repository\ShellcraftLessonProgressRepository;

/**
 * Abzeichen werden aus den Daten berechnet, es gibt keine eigene Tabelle. Neue Abzeichen am Lektionsende =
 * Unterschied zwischen vorher und nachher.
 */
final readonly class BadgeService
{
    /** id => [Titel, Beschreibung (verdient), Icon (lucide), Farbe, Aufgabe (noch offen)] */
    public const array BADGES = [
        'first-lesson' => ['Erste Schritte', 'Deine erste Lektion abgeschlossen.', 'lucide:footprints', '#3fb950', 'Schließe deine erste Lektion ab.'],
        'first-pipe' => ['Erste Pipe', 'Zwei Befehle mit | verbunden.', 'lucide:git-commit-horizontal', '#39c5cf', 'Verbinde zwei Befehle mit |.'],
        'needle' => ['Nadel im Heuhaufen', 'Die grep-Lektion abgeschlossen.', 'lucide:search', '#39c5cf', 'Schließe die grep-Lektion ab.'],
        'no-hint' => ['Ohne Hinweis', 'Eine Lektion ganz ohne Fehler und Hinweis geschafft.', 'lucide:sparkles', '#e3b341', 'Schaffe eine Lektion ohne Fehler und ohne Hinweis.'],
        'streak-7' => ['7 Tage am Stück', 'Sieben Tage in Folge gelernt.', 'lucide:flame', '#b0a8c8', 'Lerne sieben Tage in Folge.'],
        'streak-30' => ['Dranbleiber', 'Dreißig Tage in Folge gelernt.', 'lucide:mountain', '#b0a8c8', 'Lerne dreißig Tage in Folge.'],
        'night-owl' => ['Nachteule', 'Eine Aufgabe zwischen Mitternacht und 5 Uhr gelöst.', 'lucide:moon', '#a371f7', 'Löse eine Aufgabe zwischen Mitternacht und 5 Uhr.'],
        'hundred' => ['Hundert', '100 Aufgaben richtig gelöst.', 'lucide:trophy', '#e3b341', 'Löse 100 Aufgaben richtig.'],
        'box-5' => ['Sitzt!', 'Eine Aufgabe bis in Kasten 5 gebracht.', 'lucide:archive', '#58a6ff', 'Bring eine Aufgabe bis in Kasten 5.'],
        'module-done' => ['Modul gemeistert', 'Alle Lektionen eines Moduls abgeschlossen.', 'lucide:medal', '#db61a2', 'Schließe alle Lektionen eines Moduls ab.'],
    ];

    public function __construct(
        private ContentRepository $content,
        private ProgressService $progress,
        private StatsService $stats,
        private ShellcraftAttemptRepository $attempts,
        private ShellcraftLessonProgressRepository $lessonProgress,
    ) {
    }

    /** @return list<string> IDs der verdienten Abzeichen, in der Reihenfolge von BADGES */
    public function earned(User $user): array
    {
        $profile = $this->progress->profile($user);
        $progress = $this->lessonProgress->findByLesson($user);
        $completed = array_keys(array_filter($progress, static fn ($p): bool => $p->isCompleted()));
        $times = $this->attempts->correctTimesSince($user, new \DateTimeImmutable('2000-01-01'));

        $moduleDone = false;
        foreach ($this->content->modules() as $module) {
            if ([] !== $module->lessons && [] === array_diff(array_map(static fn ($l): string => $l->id, $module->lessons), $completed)) {
                $moduleDone = true;
            }
        }

        $checks = [
            'first-lesson' => [] !== $completed,
            'first-pipe' => $this->attempts->countCorrectContaining($user, '|') > 0,
            'needle' => \in_array('text.grep', $completed, true),
            'no-hint' => [] !== array_filter($progress, static fn ($p): bool => $p->isPerfect()),
            'streak-7' => $profile->getLongestStreak() >= 7,
            'streak-30' => $profile->getLongestStreak() >= 30,
            'night-owl' => [] !== array_filter($times, static fn (\DateTimeImmutable $t): bool => (int) $t->format('G') < 5),
            'hundred' => \count($times) >= 100,
            'box-5' => [] !== array_filter($this->stats->cardsByExercise($user), static fn ($c): bool => ShellcraftCard::MAX_BOX === $c->getBox()),
            'module-done' => $moduleDone,
        ];

        return array_keys(array_filter($checks));
    }

    /** @return array{id: string, title: string, description: string, icon: string, color: string, todo: string} */
    public static function describe(string $id): array
    {
        [$title, $description, $icon, $color, $todo] = self::BADGES[$id];

        return ['id' => $id, 'title' => $title, 'description' => $description, 'icon' => $icon, 'color' => $color, 'todo' => $todo];
    }
}

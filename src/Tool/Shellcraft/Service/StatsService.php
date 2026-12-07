<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Service;

use App\Entity\User;
use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Content\Lesson;
use App\Tool\Shellcraft\Content\Module;
use App\Tool\Shellcraft\Entity\ShellcraftCard;
use App\Tool\Shellcraft\Repository\ShellcraftAttemptRepository;
use App\Tool\Shellcraft\Repository\ShellcraftCardRepository;
use App\Tool\Shellcraft\Repository\ShellcraftLessonProgressRepository;

/** Zahlen für Statusleiste, Übersicht, Modulseite und Statistik – alles aus den Daten berechnet. */
final readonly class StatsService
{
    public function __construct(
        private ContentRepository $content,
        private ProgressService $progress,
        private ShellcraftAttemptRepository $attempts,
        private ShellcraftCardRepository $cards,
        private ShellcraftLessonProgressRepository $lessonProgress,
        private ShellcraftClock $clock,
    ) {
    }

    /** Statusleiste: Name, Level, Streak, Tagesziel. */
    public function hud(User $user): array
    {
        $profile = $this->progress->profile($user);
        $today = $this->attempts->countCorrectSince($user, $this->clock->today());

        return [
            'name' => $user->getPublicName(),
            'initial' => mb_strtoupper(mb_substr($user->getPublicName(), 0, 1)),
            'level' => Leveling::forXp($profile->getXp()),
            'streak' => $this->progress->currentStreak($profile),
            'activeToday' => $this->progress->activeToday($profile),
            'shield' => $this->progress->shieldState($profile),
            'today' => $today,
            'goal' => $profile->getDailyGoal(),
            'goalPercent' => min(100, (int) round(100 * $today / max(1, $profile->getDailyGoal()))),
        ];
    }

    /** @return array<string, ShellcraftCard> Aufgabe → Karte, nur für Aufgaben, die es noch gibt */
    public function cardsByExercise(User $user): array
    {
        $out = [];
        foreach ($this->cards->findForUser($user) as $card) {
            if (null !== $this->content->exercise($card->getExerciseId())) {
                $out[$card->getExerciseId()] = $card;
            }
        }

        return $out;
    }

    /** @return list<array{module: Module, lessons: int, completed: int, started: bool, percent: int, mastered: int}> */
    public function modules(User $user): array
    {
        $progress = $this->lessonProgress->findByLesson($user);
        $cards = $this->cardsByExercise($user);
        $out = [];
        foreach ($this->content->modules() as $module) {
            $completed = 0;
            $started = false;
            $mastered = 0;
            foreach ($module->lessons as $lesson) {
                $p = $progress[$lesson->id] ?? null;
                $completed += $p?->isCompleted() ? 1 : 0;
                $started = $started || null !== $p;
                if ($this->isMastered($lesson, $cards)) {
                    ++$mastered;
                }
            }
            $count = \count($module->lessons);
            $out[] = [
                'module' => $module,
                'lessons' => $count,
                'completed' => $completed,
                'started' => $started,
                'percent' => 0 === $count ? 0 : (int) round(100 * $completed / $count),
                'mastered' => $mastered,
            ];
        }

        return $out;
    }

    /** Gemeistert: alle Aufgaben der Lektion liegen in Kasten 5. */
    public function isMastered(Lesson $lesson, array $cards): bool
    {
        $exercises = $lesson->exercises();
        if ([] === $exercises) {
            return false;
        }
        foreach ($exercises as $exercise) {
            if (($cards[$exercise->id] ?? null)?->getBox() !== ShellcraftCard::MAX_BOX) {
                return false;
            }
        }

        return true;
    }

    /**
     * Empfohlen als Nächstes: die erste nicht abgeschlossene Lektion in der empfohlenen Reihenfolge – überall oder
     * nur in einem Bereich (Module::TERMINAL, Module::WISSEN).
     */
    public function recommended(User $user, ?string $area = null): ?Lesson
    {
        $progress = $this->lessonProgress->findByLesson($user);
        foreach ($this->content->modules() as $module) {
            if (null !== $area && $module->area !== $area) {
                continue;
            }
            foreach ($module->lessons as $lesson) {
                if (!($progress[$lesson->id] ?? null)?->isCompleted()) {
                    return $lesson;
                }
            }
        }

        return null;
    }

    /** @return array{lesson: Lesson, step: int, total: int}|null Die zuletzt angefangene, nicht beendete Lektion */
    public function continueLesson(User $user): ?array
    {
        foreach ($this->lessonProgress->findUnfinished($user) as $progress) {
            $lesson = $this->content->lesson($progress->getLessonId());
            if (null !== $lesson && $progress->getCurrentStep() < \count($lesson->playSteps())) {
                return ['lesson' => $lesson, 'step' => $progress->getCurrentStep(), 'total' => \count($lesson->playSteps())];
            }
        }

        return null;
    }

    /** @return list<string> IDs der heute fälligen Aufgaben, die es noch gibt */
    public function dueExerciseIds(User $user, int $limit = 200): array
    {
        $ids = [];
        foreach ($this->cards->findDue($user, $this->clock->today(), $limit) as $card) {
            if (null !== $this->content->exercise($card->getExerciseId())) {
                $ids[] = $card->getExerciseId();
            }
        }

        return $ids;
    }

    /** @return array<int, int> Kasten 1–5 → Anzahl Karten */
    public function boxCounts(User $user): array
    {
        $counts = array_fill(1, ShellcraftCard::MAX_BOX, 0);
        foreach ($this->cardsByExercise($user) as $card) {
            ++$counts[$card->getBox()];
        }

        return $counts;
    }

    /**
     * Aktivität der letzten 26 Wochen (richtige Antworten pro Tag), als Spalten (Wochen) mit je 7 Tagen (Mo–So).
     *
     * @return array{weeks: list<list<array{date: string, count: int, level: int, future: bool}>>, total: int, activeDays: int}
     */
    public function heatmap(User $user, int $weeks = 26): array
    {
        $today = $this->clock->today();
        $start = $today->modify('monday this week')->modify('-'.($weeks - 1).' weeks');
        $counts = [];
        foreach ($this->attempts->correctTimesSince($user, $start) as $time) {
            $day = $time->format('Y-m-d');
            $counts[$day] = ($counts[$day] ?? 0) + 1;
        }

        $grid = [];
        for ($w = 0; $w < $weeks; ++$w) {
            $column = [];
            for ($d = 0; $d < 7; ++$d) {
                $date = $start->modify('+'.($w * 7 + $d).' days');
                $key = $date->format('Y-m-d');
                $count = $counts[$key] ?? 0;
                $column[] = [
                    'date' => $key,
                    'count' => $count,
                    'level' => match (true) { 0 === $count => 0, $count < 4 => 1, $count < 10 => 2, $count < 20 => 3, default => 4 },
                    'future' => $key > $today->format('Y-m-d'),
                ];
            }
            $grid[] = $column;
        }

        return ['weeks' => $grid, 'total' => array_sum($counts), 'activeDays' => \count($counts)];
    }

    /** @return list<array{module: Module, total: int, correct: int, percent: int}> Trefferquote je Modul (nur geübte) */
    public function accuracyByModule(User $user): array
    {
        $byLesson = $this->attempts->totalsByLesson($user);
        $out = [];
        foreach ($this->content->modules() as $module) {
            $total = 0;
            $correct = 0;
            foreach ($module->lessons as $lesson) {
                $total += $byLesson[$lesson->id]['total'] ?? 0;
                $correct += $byLesson[$lesson->id]['correct'] ?? 0;
            }
            if ($total > 0) {
                $out[] = ['module' => $module, 'total' => $total, 'correct' => $correct, 'percent' => (int) round(100 * $correct / $total)];
            }
        }
        usort($out, static fn (array $a, array $b): int => $a['percent'] <=> $b['percent']);

        return $out;
    }

    /** @return list<array{step: \App\Tool\Shellcraft\Content\Step, lesson: Lesson, misses: int}> */
    public function weakest(User $user, int $limit = 5): array
    {
        $out = [];
        foreach ($this->attempts->mostMissed($user, $limit * 2) as $exerciseId => $misses) {
            $step = $this->content->exercise($exerciseId);
            $lesson = null === $step ? null : $this->content->lesson($step->lessonId);
            if (null !== $lesson && \count($out) < $limit) {
                $out[] = ['step' => $step, 'lesson' => $lesson, 'misses' => $misses];
            }
        }

        return $out;
    }
}

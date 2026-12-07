<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Service;

use App\Entity\User;
use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Content\Module;
use App\Tool\Shellcraft\Content\Step;
use App\Tool\Shellcraft\Repository\ShellcraftAttemptRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Bereich „Sprache“ (Fremdwörter): welche Aufgaben heute dran sind, und das Popup „Fremdwort des Tages“
 * (docs/shellcraft/concept.md → Bereich „Sprache“).
 *
 * Auswahl: zuerst fällige Karten, dann neue Aufgaben (Bedeutungsfragen vor Lückentext und eigenen Sätzen, damit
 * man ein Wort kennenlernt, bevor man es einsetzen muss), zuletzt Übung des Tages ohne XP.
 */
final readonly class WordService
{
    /** Typen, mit denen man ein neues Wort kennenlernt. */
    private const array INTRO_TYPES = [Step::CHOICE, Step::PREDICT, Step::MATCH];

    public function __construct(
        private ContentRepository $content,
        private StatsService $stats,
        private ProgressService $progress,
        private ShellcraftAttemptRepository $attempts,
        private ShellcraftClock $clock,
        private EntityManagerInterface $em,
    ) {
    }

    /** @return list<string> Aufgaben-IDs für die nächste Runde Fremdwörter */
    public function pick(User $user, int $count): array
    {
        $all = $this->exercises();
        if ([] === $all || $count < 1) {
            return [];
        }
        $cards = $this->stats->cardsByExercise($user);
        $picked = [];
        foreach ($this->stats->dueExerciseIds($user) as $id) {
            if (isset($all[$id])) {
                $picked[$id] = true;
            }
        }
        $fresh = array_filter($all, static fn (Step $s): bool => !isset($cards[$s->id]));
        $intro = array_filter($fresh, static fn (Step $s): bool => \in_array($s->type, self::INTRO_TYPES, true));
        foreach ([...array_keys($intro), ...array_keys($fresh)] as $id) {
            $picked[$id] = true;
        }
        if (\count($picked) < $count) {
            // alles gelernt und nichts fällig: Übung, jeden Tag anders gemischt
            $rest = array_keys(array_diff_key($all, $picked));
            $seed = $this->clock->today()->format('Y-m-d').'|'.$user->getId();
            usort($rest, static fn (string $a, string $b): int => crc32($seed.$a) <=> crc32($seed.$b));
            foreach ($rest as $id) {
                $picked[$id] = true;
            }
        }

        return \array_slice(array_keys($picked), 0, $count);
    }

    /**
     * Popup „Fremdwort des Tages“: die Aufgabe, falls es heute kommen soll – und merkt sich dann, dass es heute
     * schon da war. Null, wenn abgeschaltet, heute schon gezeigt, heute schon Fremdwörter geübt oder es keine gibt.
     */
    public function takePopup(User $user): ?string
    {
        $profile = $this->progress->profile($user);
        $today = $this->clock->today();
        if (!$profile->isWordPopup() || $profile->getWordPopupOn()?->format('Y-m-d') === $today->format('Y-m-d')) {
            return null;
        }
        $lessons = array_values(array_unique(array_map(static fn (Step $s): string => $s->lessonId, $this->exercises())));
        if ($this->attempts->countSinceInLessons($user, $today, $lessons) > 0) {
            return null;
        }
        $id = $this->pick($user, 1)[0] ?? null;
        if (null !== $id) {
            $profile->setWordPopupOn($today);
            $this->em->flush();
        }

        return $id;
    }

    /** @return array<string, Step> alle Aufgaben im Bereich Sprache, in empfohlener Reihenfolge */
    private function exercises(): array
    {
        $out = [];
        foreach ($this->content->modules() as $module) {
            if (Module::SPRACHE !== $module->area) {
                continue;
            }
            foreach ($module->lessons as $lesson) {
                foreach ($lesson->exercises() as $step) {
                    $out[(string) $step->id] = $step;
                }
            }
        }

        return $out;
    }
}

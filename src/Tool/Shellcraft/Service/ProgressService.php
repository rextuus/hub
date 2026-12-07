<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Service;

use App\Entity\User;
use App\Tool\Shellcraft\Content\Lesson;
use App\Tool\Shellcraft\Content\Step;
use App\Tool\Shellcraft\Entity\ShellcraftAttempt;
use App\Tool\Shellcraft\Entity\ShellcraftCard;
use App\Tool\Shellcraft\Entity\ShellcraftLessonProgress;
use App\Tool\Shellcraft\Entity\ShellcraftProfile;
use App\Tool\Shellcraft\Repository\ShellcraftCardRepository;
use App\Tool\Shellcraft\Repository\ShellcraftLessonProgressRepository;
use App\Tool\Shellcraft\Repository\ShellcraftProfileRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Alles, was beim Lernen gezählt wird: Antworten protokollieren, XP, Streak (mit Streak-Schutz), Leitner-Karten
 * und der Stand der Lektionen.
 *
 * XP gibt es nur, wenn eine Aufgabe neu oder zur Wiederholung fällig ist – wer eine Lektion wiederholt, übt,
 * sammelt aber keine Punkte für die Rangliste. Auf Anhieb (ohne Fehler und Hinweis) 10 XP, sonst 5, nach
 * „Lösung zeigen“ 0.
 */
final readonly class ProgressService
{
    public const int XP_FIRST_TRY = 10;
    public const int XP_WITH_HELP = 5;

    public function __construct(
        private EntityManagerInterface $em,
        private ShellcraftProfileRepository $profiles,
        private ShellcraftCardRepository $cards,
        private ShellcraftLessonProgressRepository $lessonProgress,
        private ShellcraftClock $clock,
    ) {
    }

    public function profile(User $user): ShellcraftProfile
    {
        $profile = $this->profiles->findOneByUser($user);
        if (null === $profile) {
            $profile = new ShellcraftProfile($user, $this->clock->now());
            $this->em->persist($profile);
            $this->em->flush();
        }

        return $profile;
    }

    /**
     * Eine geprüfte Antwort. $final = richtig oder „Lösung zeigen“ (die Aufgabe ist damit erledigt).
     *
     * @return array{xp: int, box: int|null, due: bool}
     */
    public function recordAnswer(User $user, Step $step, string $answer, bool $correct, bool $usedHint, int $tries, bool $revealed = false): array
    {
        $now = $this->clock->now();
        $attempt = (new ShellcraftAttempt($user, (string) $step->id, $step->lessonId, $answer, $correct, $now))
            ->setUsedHint($usedHint)
            ->setRevealed($revealed);
        $this->em->persist($attempt);

        $result = ['xp' => 0, 'box' => null, 'due' => false];
        if ($correct || $revealed) {
            $today = $this->clock->today();
            $card = $this->cards->findOneFor($user, (string) $step->id);
            $due = null === $card || $card->isDue($today);
            $knewIt = $correct && !$revealed && 0 === $tries && !$usedHint;

            if (null === $card) {
                $card = new ShellcraftCard($user, (string) $step->id, $today);
                $this->em->persist($card);
            }
            // Nicht fällig und gewusst: nur geübt, die Karte bleibt, wo sie ist. Nicht gewusst: immer zurück in Kasten 1.
            if ($due || !$knewIt) {
                $card->answer($knewIt, $today, $now);
            }

            $xp = $due && $correct && !$revealed ? ($knewIt ? self::XP_FIRST_TRY : self::XP_WITH_HELP) : 0;
            $attempt->setXp($xp);
            $profile = $this->profile($user);
            $profile->addXp($xp);
            if ($correct && !$revealed) {
                $this->touchStreak($profile);
            }
            $result = ['xp' => $xp, 'box' => $card->getBox(), 'due' => $due];
        }
        $this->em->flush();

        return $result;
    }

    /** Heute etwas gelöst: Streak weiterzählen. Ein verpasster Tag pro ISO-Woche wird verziehen. */
    public function touchStreak(ShellcraftProfile $profile): void
    {
        $today = $this->clock->today();
        $last = $profile->getLastActiveDate();
        $daysSince = null === $last ? null : $this->daysBetween($last, $today);

        if (0 === $daysSince) {
            return;
        }
        if (1 === $daysSince) {
            $profile->setStreak($profile->getStreak() + 1);
        } elseif (2 === $daysSince && $profile->getFreezeUsedWeek() !== $this->clock->isoWeek($today) && $profile->getStreak() > 0) {
            $profile->setStreak($profile->getStreak() + 1);
            $profile->setFreezeUsedWeek($this->clock->isoWeek($today));
        } else {
            $profile->setStreak(1);
        }
        $profile->setLastActiveDate($today);
    }

    /** Der Streak, wie er gerade angezeigt wird: 0, wenn er schon gerissen ist (auch ohne neue Antwort). */
    public function currentStreak(ShellcraftProfile $profile): int
    {
        $last = $profile->getLastActiveDate();
        if (null === $last) {
            return 0;
        }
        $today = $this->clock->today();
        $days = $this->daysBetween($last, $today);
        if ($days <= 1) {
            return $profile->getStreak();
        }
        if (2 === $days && $profile->getFreezeUsedWeek() !== $this->clock->isoWeek($today)) {
            return $profile->getStreak();
        }

        return 0;
    }

    /**
     * Streak-Schutz für die Anzeige (dezent, Schild neben der Flamme):
     * saving = gestern verpasst, der Schutz hält den Streak – heute lernen, sonst reißt er;
     * used = diese Woche schon verbraucht; ready = bereit.
     */
    public function shieldState(ShellcraftProfile $profile): string
    {
        $today = $this->clock->today();
        $week = $this->clock->isoWeek($today);
        $last = $profile->getLastActiveDate();
        if (null !== $last && 2 === $this->daysBetween($last, $today) && $profile->getFreezeUsedWeek() !== $week && $profile->getStreak() > 0) {
            return 'saving';
        }

        return $profile->getFreezeUsedWeek() === $week ? 'used' : 'ready';
    }

    /** Heute schon etwas gelöst? (Sonst ist der Streak in Gefahr.) */
    public function activeToday(ShellcraftProfile $profile): bool
    {
        $last = $profile->getLastActiveDate();

        return null !== $last && 0 === $this->daysBetween($last, $this->clock->today());
    }

    public function chooseLevel(User $user, int $level): void
    {
        $this->profile($user)->setExplainLevel($level);
        $this->em->flush();
    }

    public function lessonProgress(User $user, string $lessonId): ?ShellcraftLessonProgress
    {
        return $this->lessonProgress->findOneFor($user, $lessonId);
    }

    public function moveTo(User $user, Lesson $lesson, int $step): void
    {
        $progress = $this->lessonProgress->findOneFor($user, $lesson->id);
        if (null === $progress) {
            $progress = new ShellcraftLessonProgress($user, $lesson->id, $this->clock->now());
            $this->em->persist($progress);
        }
        $progress->moveTo($step, $this->clock->now());
        $this->em->flush();
    }

    public function completeLesson(User $user, Lesson $lesson, int $score, bool $perfect): ShellcraftLessonProgress
    {
        $progress = $this->lessonProgress->findOneFor($user, $lesson->id);
        if (null === $progress) {
            $progress = new ShellcraftLessonProgress($user, $lesson->id, $this->clock->now());
            $this->em->persist($progress);
        }
        $progress->complete($score, $perfect, $this->clock->now());
        $this->em->flush();

        return $progress;
    }

    private function daysBetween(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        $a = new \DateTimeImmutable($from->format('Y-m-d'), new \DateTimeZone('UTC'));
        $b = new \DateTimeImmutable($to->format('Y-m-d'), new \DateTimeZone('UTC'));

        return (int) $a->diff($b)->format('%r%a');
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Tool\Shellcraft;

use App\Entity\User;
use App\Tool\Shellcraft\Entity\ShellcraftCard;
use App\Tool\Shellcraft\Entity\ShellcraftProfile;
use App\Tool\Shellcraft\Service\ProgressService;
use App\Tool\Shellcraft\Service\ShellcraftClock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/** Streak mit Streak-Schutz (ein verpasster Tag pro ISO-Woche) und Leitner-Intervalle. */
final class StreakTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private ProfileUnderTest $p;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->p = new ProfileUnderTest();
    }

    public function testConsecutiveDaysCount(): void
    {
        $this->solveOn('2026-12-01');
        $this->solveOn('2026-12-01');
        self::assertSame(1, $this->p->profile->getStreak());
        $this->solveOn('2026-12-02');
        $this->solveOn('2026-12-03');
        self::assertSame(3, $this->p->profile->getStreak());
        self::assertSame(3, $this->p->profile->getLongestStreak());
    }

    public function testOneMissedDayPerWeekIsForgiven(): void
    {
        $this->solveOn('2026-11-30'); // Mo
        $this->solveOn('2026-12-02'); // Mi – Di verpasst, verziehen
        self::assertSame(2, $this->p->profile->getStreak());
        self::assertSame('2026-W49', $this->p->profile->getFreezeUsedWeek());

        $this->solveOn('2026-12-04'); // Fr – Do verpasst, Schutz der Woche schon verbraucht
        self::assertSame(1, $this->p->profile->getStreak());
        self::assertSame(2, $this->p->profile->getLongestStreak());
    }

    public function testTwoMissedDaysBreakTheStreak(): void
    {
        $this->solveOn('2026-12-01');
        $this->solveOn('2026-12-04');
        self::assertSame(1, $this->p->profile->getStreak());
    }

    public function testDisplayedStreakDropsToZeroWhenBroken(): void
    {
        $this->solveOn('2026-12-01');
        $this->solveOn('2026-12-02');
        self::mockTime('2026-12-03 20:00 Europe/Berlin');
        self::assertSame(2, $this->service()->currentStreak($this->p->profile), 'heute noch offen');
        self::mockTime('2026-12-04 20:00 Europe/Berlin');
        self::assertSame(2, $this->service()->currentStreak($this->p->profile), 'gestern verpasst, Schutz greift noch');
        self::mockTime('2026-12-05 20:00 Europe/Berlin');
        self::assertSame(0, $this->service()->currentStreak($this->p->profile));
    }

    public function testShieldStateForTheStatusBar(): void
    {
        $this->solveOn('2026-11-30'); // Mo
        self::assertSame('ready', $this->service()->shieldState($this->p->profile));
        self::mockTime('2026-12-02 08:00 Europe/Berlin'); // Mi früh, Di verpasst
        self::assertSame('saving', $this->service()->shieldState($this->p->profile), 'der Schutz hält gerade den Streak');
        $this->solveOn('2026-12-02');
        self::assertSame('used', $this->service()->shieldState($this->p->profile));
        self::mockTime('2026-12-07 08:00 Europe/Berlin'); // neue Woche
        self::assertSame('ready', $this->service()->shieldState($this->p->profile));
    }

    public function testLeitnerIntervals(): void
    {
        $user = new User();
        $today = new \DateTimeImmutable('2026-12-02');
        $card = new ShellcraftCard($user, 'a.b.c', $today);
        self::assertTrue($card->isDue($today));

        $card->answer(true, $today, $today);
        self::assertSame([2, '2026-12-04'], [$card->getBox(), $card->getDueAt()->format('Y-m-d')]);
        foreach ([[3, '2026-12-06'], [4, '2026-12-10'], [5, '2026-12-18'], [5, '2026-12-18']] as [$box, $due]) {
            $card->answer(true, $today, $today);
            self::assertSame([$box, $due], [$card->getBox(), $card->getDueAt()->format('Y-m-d')]);
        }
        $card->answer(false, $today, $today);
        self::assertSame([1, '2026-12-03'], [$card->getBox(), $card->getDueAt()->format('Y-m-d')]);
        self::assertFalse($card->isDue($today));
    }

    private function solveOn(string $day): void
    {
        self::mockTime($day.' 12:00 Europe/Berlin');
        $this->service()->touchStreak($this->p->profile);
    }

    private function service(): ProgressService
    {
        return new ProgressService(
            self::getContainer()->get(EntityManagerInterface::class),
            self::getContainer()->get(\App\Tool\Shellcraft\Repository\ShellcraftProfileRepository::class),
            self::getContainer()->get(\App\Tool\Shellcraft\Repository\ShellcraftCardRepository::class),
            self::getContainer()->get(\App\Tool\Shellcraft\Repository\ShellcraftLessonProgressRepository::class),
            new ShellcraftClock(self::getContainer()->get(\Psr\Clock\ClockInterface::class)),
        );
    }
}

/** @internal */
final class ProfileUnderTest
{
    public ShellcraftProfile $profile;

    public function __construct()
    {
        $this->profile = new ShellcraftProfile(new User(), new \DateTimeImmutable('2026-01-01'));
    }
}

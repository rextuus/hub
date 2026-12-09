<?php

declare(strict_types=1);

namespace App\Tests\Tool\Shellcraft;

use App\Entity\User;
use App\Tool\Shellcraft\Component\ShellcraftPlayer;
use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Content\Step;
use App\Tool\Shellcraft\Entity\ShellcraftAttempt;
use App\Tool\Shellcraft\Repository\ShellcraftCardRepository;
use App\Tool\Shellcraft\Repository\ShellcraftLessonProgressRepository;
use App\Tool\Shellcraft\Repository\ShellcraftProfileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/**
 * Spielt Lektionen über die echte Live Component (HTTP an /_components): XP, Leitner-Karten, Lektionsstand,
 * Wiederholung. Läuft gegen die echten Inhalte (shell.navigation) und liest die Lösungen aus der Datei.
 */
final class ShellcraftPlayerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use InteractsWithLiveComponents;

    private const string LESSON = 'shell.navigation';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $user;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::mockTime('2026-12-02 18:00:00 Europe/Berlin');
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->user = (new User())->setEmail('player-'.bin2hex(random_bytes(4)).'@example.test')->setDisplayName('Player '.bin2hex(random_bytes(3)))->setPassword('x');
        $this->em->persist($this->user);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->em->clear();
        $this->em->remove($this->em->find(User::class, $this->user->getId()));
        $this->em->flush();
        parent::tearDown();
    }

    public function testPerfectRunGivesFullXpCardsAndCompletesLesson(): void
    {
        $player = $this->player();
        $steps = $this->steps();

        $player->call('chooseLevel', ['level' => 3]);
        self::assertSame(3, $player->component()->level);

        $this->playThrough($player, $steps);

        $component = $player->component();
        self::assertSame(ShellcraftPlayer::FINISHED, $component->status);
        $exercises = \count(array_filter($steps, static fn (Step $s): bool => $s->isExercise()));
        self::assertSame(10 * $exercises, $component->sessionXp);
        self::assertTrue($component->summary['perfect']);
        self::assertSame($exercises, $component->summary['firstTry']);
        self::assertContains('first-lesson', $component->summary['newBadges']);
        self::assertStringContainsString('Perfekte Lektion', $player->render()->toString());

        $profile = $this->profile();
        self::assertSame(10 * $exercises, $profile->getXp());
        self::assertSame(1, $profile->getStreak());
        self::assertSame(3, $profile->getExplainLevel());

        $progress = self::getContainer()->get(ShellcraftLessonProgressRepository::class)->findOneFor($this->user, self::LESSON);
        self::assertTrue($progress->isCompleted());
        self::assertTrue($progress->isPerfect());

        $cards = self::getContainer()->get(ShellcraftCardRepository::class)->findForUser($this->user);
        self::assertCount($exercises, $cards);
        foreach ($cards as $card) {
            self::assertSame(2, $card->getBox());
            self::assertSame('2026-12-04', $card->getDueAt()->format('Y-m-d'));
        }
    }

    public function testWrongAnswerHintAndRevealCostXp(): void
    {
        $player = $this->player();
        $steps = $this->steps();

        // zur ersten command-Aufgabe vorspulen (richtig beantworten, was davor kommt)
        $index = $this->firstIndex($steps, Step::COMMAND);
        $this->playThrough($player, \array_slice($steps, 0, $index, true));
        self::assertSame($index, $player->component()->index);

        $player->set('answer', 'rm -rf /');
        $player->call('check');
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status);
        self::assertSame(0, $player->component()->combo);

        $player->call('retry');
        $player->call('hint');
        self::assertTrue($player->component()->hintShown);
        $player->set('answer', (string) $steps[$index]->solution);
        $player->call('check');
        self::assertSame(ShellcraftPlayer::RIGHT, $player->component()->status);
        self::assertSame(5, $player->component()->lastXp);
        self::assertSame('hint', $player->component()->results[$index]);
        $player->call('next');

        // die nächste Aufgabe aufdecken: 0 XP, Kasten 1
        while (!$steps[$player->component()->index]->isExercise()) {
            $player->call('next');
        }
        $revealIndex = $player->component()->index;
        $xpBefore = $player->component()->sessionXp;
        $player->call('reveal');
        self::assertSame(ShellcraftPlayer::REVEALED, $player->component()->status);
        self::assertSame($xpBefore, $player->component()->sessionXp);

        $card = self::getContainer()->get(ShellcraftCardRepository::class)->findOneFor($this->user, (string) $steps[$revealIndex]->id);
        self::assertSame(1, $card->getBox());
        $attempts = $this->em->getRepository(ShellcraftAttempt::class)->findBy(['user' => $this->user, 'exerciseId' => $steps[$revealIndex]->id]);
        self::assertTrue($attempts[0]->isRevealed());
    }

    public function testExercisesCannotBeSkippedWithoutAnswer(): void
    {
        $player = $this->player();
        $steps = $this->steps();
        $index = $this->firstIndex($steps, Step::COMMAND);
        $this->playThrough($player, \array_slice($steps, 0, $index, true));

        $player->call('next');
        self::assertSame($index, $player->component()->index, 'next() darf eine offene Aufgabe nicht überspringen');
    }

    public function testReplayGivesNoXpUntilDue(): void
    {
        $this->playThrough($this->player(), $this->steps());
        $xp = $this->profile()->getXp();

        $this->em->clear();
        $again = $this->player();
        self::assertSame(0, $again->component()->index, 'abgeschlossene Lektion beginnt von vorn');
        $this->playThrough($again, $this->steps());
        self::assertSame(0, $again->component()->sessionXp);
        $this->em->clear();
        self::assertSame($xp, $this->profile()->getXp());
    }

    public function testResumesWhereYouLeftOff(): void
    {
        $player = $this->player();
        $player->call('next');
        $player->call('next');
        self::assertSame(2, $player->component()->index);

        self::assertSame(2, $this->player()->component()->index);
    }

    public function testReviewShowsDueExercisesAndPromotesThem(): void
    {
        $this->playThrough($this->player(), $this->steps());

        $review = $this->createLiveComponent('ShellcraftPlayer', ['mode' => 'review'], $this->client)->actingAs($this->user);
        self::assertSame([], $review->component()->queue, 'direkt danach ist nichts fällig');

        self::mockTime('2026-12-04 08:00:00 Europe/Berlin');
        $review = $this->createLiveComponent('ShellcraftPlayer', ['mode' => 'review'], $this->client)->actingAs($this->user);
        $queue = $review->component()->queue;
        self::assertNotEmpty($queue);

        $content = self::getContainer()->get(ContentRepository::class);
        $this->playThrough($review, array_map(static fn (string $id): Step => $content->exercise($id), $queue));
        self::assertSame(ShellcraftPlayer::FINISHED, $review->component()->status);
        self::assertSame(10 * \count($queue), $review->component()->sessionXp);

        $this->em->clear();
        foreach (self::getContainer()->get(ShellcraftCardRepository::class)->findForUser($this->user) as $card) {
            if (\in_array($card->getExerciseId(), $queue, true)) {
                self::assertSame(3, $card->getBox());
            }
        }
        self::assertSame(2, $this->profile()->getStreak(), '2.12. und 4.12.: ein verpasster Tag wird verziehen');
    }

    /** Jede Lektion lässt sich mit ihren Musterlösungen bis zum Ende spielen (alle Aufgabentypen, echte Inhalte). */
    public function testEveryLessonCanBePlayedWithItsSolutions(): void
    {
        $content = self::getContainer()->get(ContentRepository::class);
        foreach ($content->lessons() as $lesson) {
            $player = $this->createLiveComponent('ShellcraftPlayer', ['lessonId' => $lesson->id, 'mode' => 'lesson'], $this->client)->actingAs($this->user);
            $this->playThrough($player, $lesson->playSteps());
            self::assertSame(ShellcraftPlayer::FINISHED, $player->component()->status, $lesson->id);
            self::assertTrue($player->component()->summary['perfect'], $lesson->id);
            $player->render();
        }
    }

    public function testTerminalScenarioAndUnknownCommands(): void
    {
        $lesson = self::getContainer()->get(ContentRepository::class)->lesson('text.grep');
        $steps = $lesson->playSteps();
        $index = $this->firstIndex($steps, Step::TERMINAL);
        $player = $this->createLiveComponent('ShellcraftPlayer', ['lessonId' => 'text.grep', 'mode' => 'lesson'], $this->client)->actingAs($this->user);
        $this->playThrough($player, \array_slice($steps, 0, $index, true));

        // Ein Befehl aus dem Szenario zeigt seine Ausgabe und zählt nicht als Fehler
        $player->set('answer', array_key_first($steps[$index]->scenario));
        $player->call('check');
        self::assertSame(ShellcraftPlayer::IDLE, $player->component()->status);
        self::assertSame('out', $player->component()->terminal[0]['kind']);
        self::assertSame('', $player->component()->answer, 'Eingabezeile wird geleert');

        // help hilft; fremde Befehle sind kein Fehlversuch, nur ein erkennbarer Lösungsversuch ist einer
        $player->set('answer', 'help');
        $player->call('check');
        self::assertSame('info', $player->component()->terminal[1]['kind']);
        $player->set('answer', 'rm -rf /');
        $player->call('check');
        self::assertSame(ShellcraftPlayer::IDLE, $player->component()->status);
        self::assertSame(0, $player->component()->tries);
        self::assertSame('info', $player->component()->terminal[2]['kind']);
        $player->set('answer', 'docker ps | grep HUB');
        $player->call('check');
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status);
        self::assertSame('error', $player->component()->terminal[3]['kind']);

        $player->call('retry');
        $player->set('answer', (string) $steps[$index]->solution);
        $player->call('check');
        self::assertSame(ShellcraftPlayer::RIGHT, $player->component()->status);
        self::assertSame(5, $player->component()->lastXp, 'nach einem Fehlversuch gibt es nur noch 5 XP');
        self::assertStringContainsString('hub-database-1', $player->render()->toString());
    }

    public function testFixStartsWithBrokenFile(): void
    {
        $lesson = self::getContainer()->get(ContentRepository::class)->lesson('compose.basics');
        $steps = $lesson->playSteps();
        $index = $this->firstIndex($steps, Step::FIX);
        $player = $this->createLiveComponent('ShellcraftPlayer', ['lessonId' => 'compose.basics', 'mode' => 'lesson'], $this->client)->actingAs($this->user);
        $this->playThrough($player, \array_slice($steps, 0, $index, true));

        self::assertSame($steps[$index]->broken, $player->component()->answer);
        $player->call('check');
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status, 'die kaputte Datei unverändert abschicken ist falsch');
        $player->call('reveal');
        self::assertSame($steps[$index]->solution, $player->component()->answer, 'Lösung zeigen schreibt sie in den Editor');
    }

    public function testWissenTypesOrderMatchSpotAndFlowQuestion(): void
    {
        $lesson = self::getContainer()->get(ContentRepository::class)->lesson('identity.oauth');
        $steps = $lesson->playSteps();
        $player = $this->createLiveComponent('ShellcraftPlayer', ['lessonId' => 'identity.oauth', 'mode' => 'lesson'], $this->client)->actingAs($this->user);

        // flow ohne Frage ist eine Erklärung, mit Frage eine Auswahl
        $flow = $this->firstIndex($steps, Step::FLOW);
        self::assertFalse($steps[$flow]->isExercise());
        $this->playThrough($player, \array_slice($steps, 0, $flow, true));
        self::assertStringContainsString('Nochmal abspielen', $player->render()->toString());

        // match: falsches Paar → WRONG, retry behält nur die richtigen Paare
        $match = $this->firstIndex($steps, Step::MATCH);
        $this->playThrough($player, \array_slice($steps, $flow, $match - $flow, true));
        $player->call('pair', ['side' => 'left', 'index' => 0]);
        $player->call('pair', ['side' => 'right', 'index' => 1]);
        $player->call('pair', ['side' => 'left', 'index' => 1]);
        $player->call('pair', ['side' => 'right', 'index' => 0]);
        $player->call('pair', ['side' => 'left', 'index' => 2]);
        $player->call('pair', ['side' => 'right', 'index' => 2]);
        $player->call('check');
        self::assertSame(ShellcraftPlayer::IDLE, $player->component()->status, 'unvollständig wird nicht geprüft');
        $player->call('pair', ['side' => 'left', 'index' => 3]);
        $player->call('pair', ['side' => 'right', 'index' => 3]);
        $player->call('check');
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status);
        $player->call('retry');
        self::assertSame([2 => 2, 3 => 3], $player->component()->pairs);
        $player->call('pair', ['side' => 'left', 'index' => 0]);
        $player->call('pair', ['side' => 'right', 'index' => 0]);
        $player->call('pair', ['side' => 'right', 'index' => 1]);
        $player->call('check');
        self::assertSame(ShellcraftPlayer::RIGHT, $player->component()->status);
        self::assertSame(5, $player->component()->lastXp);
        $player->call('next');

        // flow mit Frage: falsche Option, dann richtige
        $ask = $player->component()->index;
        self::assertTrue($steps[$ask]->isFlowQuestion());
        $wrong = array_values(array_diff(array_keys($steps[$ask]->options), [array_search($steps[$ask]->answers[0], $steps[$ask]->options, true)]))[0];
        $player->call('pick', ['option' => $wrong]);
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status);
        $player->call('retry');
        $this->playThrough($player, [$steps[$ask]]);

        // order: falsche Reihenfolge → retry behält den richtigen Anfang
        $order = $this->firstIndex($steps, Step::ORDER);
        $this->playThrough($player, \array_slice($steps, $ask + 1, $order - $ask - 1, true));
        foreach ([0, 1, 3, 2, 4] as $i) {
            $player->call('place', ['item' => $i]);
        }
        $player->call('check');
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status);
        self::assertStringContainsString('is-wrong', $player->render()->toString());
        $player->call('retry');
        self::assertSame(['0', '1'], $player->component()->selected);
        $player->call('reveal');
        self::assertSame(['0', '1', '2', '3', '4'], $player->component()->selected);
        $player->call('next');

        // spot: falsche Zeile, dann aufdecken
        $spot = $this->firstIndex($steps, Step::SPOT);
        $this->playThrough($player, \array_slice($steps, $order + 1, $spot - $order - 1, true));
        $player->call('pick', ['option' => 0]);
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status);
        $player->call('retry');
        $player->call('pick', ['option' => (int) $steps[$spot]->answers[0] - 1]);
        self::assertSame(ShellcraftPlayer::RIGHT, $player->component()->status);
        self::assertStringContainsString('oauth-client.yaml', $player->render()->toString());
    }

    /**
     * Führung (Bereich Natur): Nach dem letzten Erklärschritt darf man abschließen, ohne die Bonusfragen zu
     * beantworten – die Lektion gilt dann als erledigt.
     */
    public function testTourCanBeFinishedWithoutTheBonusQuestions(): void
    {
        $lesson = self::getContainer()->get(ContentRepository::class)->lesson('physics.forces');
        self::assertNotNull($lesson);
        $bonusStart = $lesson->bonusStart();
        self::assertNotNull($bonusStart, 'die Führung hat Bonusfragen');

        $player = $this->createLiveComponent('ShellcraftPlayer', ['lessonId' => 'physics.forces', 'mode' => 'lesson'], $this->client)
            ->actingAs($this->user);
        self::assertSame($bonusStart, $player->component()->getBonusStart());
        self::assertFalse($player->component()->getCanFinish(), 'vor der Führung nicht abschließbar');

        for ($i = 0; $i < $bonusStart; ++$i) {
            $player->call('next');
        }
        self::assertSame($bonusStart, $player->component()->index, 'alle Erklärschritte sind Erklärschritte – keiner blockiert');
        self::assertTrue($player->component()->getCanFinish());
        $html = $player->render()->toString();
        self::assertStringContainsString('Die Führung ist durch', $html, 'der Übergang wird angekündigt');
        self::assertStringContainsString('finishTour', $html, 'der Knopf zum Abschließen ist da');
        self::assertStringContainsString('Bonus 1/', $html);

        $player->call('finishTour');
        self::assertSame(ShellcraftPlayer::FINISHED, $player->component()->status);
        $summary = $player->component()->summary;
        self::assertTrue($summary['tour']);
        self::assertSame(0, $summary['answered'], 'keine Bonusfrage beantwortet');
        self::assertSame(0, $summary['xp'], 'ohne Aufgaben keine XP');
        self::assertFalse($summary['perfect']);

        $this->em->clear();
        $progress = self::getContainer()->get(ShellcraftLessonProgressRepository::class)->findOneFor($this->user, 'physics.forces');
        self::assertNotNull($progress);
        self::assertTrue($progress->isCompleted(), 'die gelesene Führung schließt die Lektion ab');
    }

    // ------------------------------------------------------------------ Hilfen

    private function player(): TestLiveComponent
    {
        return $this->createLiveComponent('ShellcraftPlayer', ['lessonId' => self::LESSON, 'mode' => 'lesson'], $this->client)
            ->actingAs($this->user);
    }

    /** @return list<Step> */
    private function steps(): array
    {
        return self::getContainer()->get(ContentRepository::class)->lesson(self::LESSON)->playSteps();
    }

    /** @param list<Step> $steps */
    private function firstIndex(array $steps, string $type): int
    {
        foreach ($steps as $i => $step) {
            if ($type === $step->type) {
                return $i;
            }
        }
        self::fail('Kein Schritt vom Typ '.$type);
    }

    /** Beantwortet alle Schritte richtig (mit der Musterlösung) und geht jeweils weiter. */
    public function testNumberInputReadsMathAndForgivesTypos(): void
    {
        $steps = self::getContainer()->get(ContentRepository::class)->lesson('algebra.equations')->playSteps();
        $player = $this->createLiveComponent('ShellcraftPlayer', ['lessonId' => 'algebra.equations', 'mode' => 'lesson'], $this->client)->actingAs($this->user);
        $square = array_search('algebra.equations.pure-square', array_map(static fn (Step $s): ?string => $s->id, $steps), true);
        $this->playThrough($player, \array_slice($steps, 0, $square, true));

        // Komma statt Semikolon: Hinweis, kein Fehlversuch
        $player->set('answer', '7, -7');
        $player->call('check');
        self::assertSame(ShellcraftPlayer::IDLE, $player->component()->status);
        self::assertSame(0, $player->component()->tries);
        self::assertStringContainsString('mit ; trennen', $player->render()->toString());

        // eine Lösung vergessen: falsch
        $player->set('answer', 'x = 7');
        $player->call('check');
        self::assertSame(ShellcraftPlayer::WRONG, $player->component()->status);
        self::assertSame('', $player->component()->notice);

        $player->call('retry');
        $player->set('answer', 'x = -7; x = 7');
        $player->call('check');
        self::assertSame(ShellcraftPlayer::RIGHT, $player->component()->status);
    }

    private function playThrough(TestLiveComponent $player, array $steps): void
    {
        foreach ($steps as $step) {
            if ($step->isChoice()) {
                foreach ($step->answers as $answer) {
                    $player->call('pick', ['option' => array_search($answer, $step->options, true)]);
                }
                if ($step->isMultiple()) {
                    $player->call('check');
                }
            } elseif (Step::ORDER === $step->type) {
                foreach (array_keys($step->items) as $i) {
                    $player->call('place', ['item' => $i]);
                }
                $player->call('check');
            } elseif (Step::MATCH === $step->type) {
                foreach (array_keys($step->pairs) as $i) {
                    $player->call('pair', ['side' => 'left', 'index' => $i]);
                    $player->call('pair', ['side' => 'right', 'index' => $i]);
                }
                $player->call('check');
            } elseif (Step::SPOT === $step->type) {
                $player->call('pick', ['option' => (int) $step->answers[0] - 1]);
            } elseif (Step::NUMBER === $step->type) {
                $player->set('answer', implode('; ', $step->answers));
                $player->call('check');
            } elseif ($step->isExercise()) {
                $player->set('answer', (string) $step->solution);
                $player->call('check');
            }
            if ($step->isExercise()) {
                self::assertSame(ShellcraftPlayer::RIGHT, $player->component()->status, 'Aufgabe '.$step->id);
            }
            $player->call('next');
        }
    }

    private function profile(): \App\Tool\Shellcraft\Entity\ShellcraftProfile
    {
        return self::getContainer()->get(ShellcraftProfileRepository::class)->findOneByUser($this->em->find(User::class, $this->user->getId()));
    }
}

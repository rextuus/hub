<?php

declare(strict_types=1);

namespace App\Tests\Tool\Shellcraft;

use App\Entity\User;
use App\Tool\Shellcraft\Component\ShellcraftPlayer;
use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Content\Module;
use App\Tool\Shellcraft\Content\Step;
use App\Tool\Shellcraft\Entity\ShellcraftCard;
use App\Tool\Shellcraft\Repository\ShellcraftProfileRepository;
use App\Tool\Shellcraft\Service\WordService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/** Bereich „Sprache“: Popup „Fremdwort des Tages“ (einmal am Tag), Auswahl der Aufgaben, Seite „Fremdwörter üben“. */
final class WordPopupTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use InteractsWithLiveComponents;

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $user;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        self::mockTime('2026-12-07 08:00:00 Europe/Berlin');
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->user = (new User())->setEmail('words-'.bin2hex(random_bytes(4)).'@example.test')->setDisplayName('Words '.bin2hex(random_bytes(3)))->setPassword('x');
        $this->em->persist($this->user);
        $this->em->flush();
        $this->client->loginUser($this->user);
    }

    protected function tearDown(): void
    {
        $this->em->clear();
        $this->em->remove($this->em->find(User::class, $this->user->getId()));
        $this->em->flush();
        parent::tearDown();
    }

    public function testPopupComesOncePerDay(): void
    {
        $this->client->request('GET', '/shellcraft');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('dialog.sc-popup .sc-player--compact');
        self::assertSelectorTextContains('.sc-popup__title', 'Fremdwort des Tages');

        $this->client->request('GET', '/shellcraft/stats');
        self::assertSelectorNotExists('dialog.sc-popup', 'am selben Tag nur einmal');

        self::mockTime('2026-12-08 07:00:00 Europe/Berlin');
        $this->client->request('GET', '/shellcraft/git');
        self::assertSelectorExists('dialog.sc-popup', 'am nächsten Tag wieder');
    }

    public function testNoPopupInsideALessonOrWhenSwitchedOff(): void
    {
        $this->client->request('GET', '/shellcraft/shell/navigation');
        self::assertSelectorNotExists('dialog.sc-popup', 'nie mitten in einer Lektion');

        $crawler = $this->client->request('GET', '/shellcraft/stats');
        $form = $crawler->filter('form.sc-settings')->form();
        $form['wordPopup']->untick();
        $this->client->submit($form);
        self::assertFalse($this->profile()->isWordPopup());

        self::mockTime('2026-12-08 07:00:00 Europe/Berlin');
        $this->client->request('GET', '/shellcraft');
        self::assertSelectorNotExists('dialog.sc-popup');
    }

    public function testNoPopupWhenWordsWerePractisedToday(): void
    {
        $words = self::getContainer()->get(WordService::class);
        $id = $words->pick($this->user, 1)[0];
        $player = $this->createLiveComponent('ShellcraftPlayer', ['mode' => 'words', 'queue' => [$id]], $this->client)->actingAs($this->user);
        $this->solve($player, $this->exercise($id));

        $this->client->request('GET', '/shellcraft');
        self::assertSelectorNotExists('dialog.sc-popup');
    }

    public function testPickPrefersDueCardsThenIntroductions(): void
    {
        $words = self::getContainer()->get(WordService::class);
        $first = $this->exercise($words->pick($this->user, 1)[0]);
        self::assertContains($first->type, [Step::CHOICE, Step::MATCH], 'ein neues Wort lernt man zuerst kennen');
        self::assertSame(Module::SPRACHE, self::getContainer()->get(ContentRepository::class)->module($first->moduleId())?->area);

        // eine fällige Karte aus dem Bereich Sprache kommt vor allem Neuen
        $cloze = array_values(array_filter(self::getContainer()->get(ContentRepository::class)->exercises(), static fn (Step $s): bool => Step::CLOZE === $s->type && 'words' === $s->moduleId()))[0];
        $card = new ShellcraftCard($this->em->find(User::class, $this->user->getId()), (string) $cloze->id, new \DateTimeImmutable('2026-12-01'));
        $this->em->persist($card);
        $this->em->flush();
        self::assertSame($cloze->id, $words->pick($this->user, 3)[0]);
        self::assertCount(5, $words->pick($this->user, 5));
    }

    public function testPopupPlayerFinishesCompactAndWordsPageRenders(): void
    {
        $id = self::getContainer()->get(WordService::class)->pick($this->user, 1)[0];
        $player = $this->createLiveComponent('ShellcraftPlayer', ['mode' => 'words', 'queue' => [$id], 'compact' => true], $this->client)->actingAs($this->user);
        self::assertStringNotContainsString('sc-ptop', $player->render()->toString(), 'im Popup keine Kopfleiste');
        $this->solve($player, $this->exercise($id));
        self::assertSame(10, $player->component()->lastXp);
        $player->call('next');
        self::assertSame(ShellcraftPlayer::FINISHED, $player->component()->status);
        self::assertStringContainsString('Mehr Fremdwörter', $player->render()->toString());

        $this->client->request('GET', '/shellcraft/wort');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sc-crumb', 'Fremdwörter 1/5');
        $this->client->request('GET', '/shellcraft/words');
        self::assertSelectorTextContains('.sc-modhead', 'Fremdwörter üben');
    }

    private function solve(\Symfony\UX\LiveComponent\Test\TestLiveComponent $player, Step $step): void
    {
        if ($step->isChoice()) {
            $player->call('pick', ['option' => array_search($step->answers[0], $step->options, true)]);
        } elseif (Step::MATCH === $step->type) {
            foreach (array_keys($step->pairs) as $i) {
                $player->call('pair', ['side' => 'left', 'index' => $i]);
                $player->call('pair', ['side' => 'right', 'index' => $i]);
            }
            $player->call('check');
        } else {
            $player->set('answer', (string) $step->solution);
            $player->call('check');
        }
        self::assertSame(ShellcraftPlayer::RIGHT, $player->component()->status);
    }

    private function exercise(string $id): Step
    {
        return self::getContainer()->get(ContentRepository::class)->exercise($id) ?? self::fail('Aufgabe '.$id.' fehlt');
    }

    private function profile(): \App\Tool\Shellcraft\Entity\ShellcraftProfile
    {
        $this->em->clear();

        return self::getContainer()->get(ShellcraftProfileRepository::class)->findOneByUser($this->em->find(User::class, $this->user->getId()));
    }
}

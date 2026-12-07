<?php

declare(strict_types=1);

namespace App\Tests\Tool\Shellcraft;

use App\Entity\User;
use App\Tool\Shellcraft\Content\ContentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Alle Shellcraft-Seiten öffnen sich für angemeldete Benutzer; Gäste müssen sich anmelden. */
final class ShellcraftPagesTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $user;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->user = (new User())->setEmail('sc-'.bin2hex(random_bytes(4)).'@example.test')->setDisplayName('Tester '.bin2hex(random_bytes(3)))->setPassword('x');
        $this->em->persist($this->user);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->em->remove($this->em->find(User::class, $this->user->getId()));
        $this->em->flush();
        parent::tearDown();
    }

    public function testGuestsAreSentToLogin(): void
    {
        $this->client->request('GET', '/shellcraft');
        self::assertResponseRedirects('/login');
    }

    public function testGuestsSeeTheWelcomePageAndMembersSkipIt(): void
    {
        $this->client->request('GET', '/shellcraft/willkommen');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sc-welcome', 'Mit Einladungscode mitmachen');
        self::assertSelectorExists('a[href="/register"]');

        $this->client->loginUser($this->user);
        $this->client->request('GET', '/shellcraft/willkommen');
        self::assertResponseRedirects('/shellcraft');
    }

    public function testMathPagesRender(): void
    {
        $this->client->loginUser($this->user);
        foreach (['/shellcraft/algebra', '/shellcraft/algebra/powers', '/shellcraft/derivative/slope'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
        $this->client->request('GET', '/shellcraft');
        self::assertSelectorExists('#bereich-mathe');
        self::assertSelectorExists('.sc-areas a[href="#bereich-wissen"]');
    }

    public function testPagesRender(): void
    {
        $this->client->loginUser($this->user);
        $content = self::getContainer()->get(ContentRepository::class);
        $module = $content->modules()[0];
        $lesson = $module->lessons[0];

        foreach (['/shellcraft', '/shellcraft/'.$module->id, '/shellcraft/'.$module->id.'/'.$lesson->slug, '/shellcraft/review', '/shellcraft/leaderboard', '/shellcraft/leaderboard?scope=total', '/shellcraft/stats'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertSelectorExists('body.sc-page', $url);
        }
    }

    public function testPlayerCarriesBothControllers(): void
    {
        $this->client->loginUser($this->user);
        $this->client->request('GET', '/shellcraft/shell/navigation');
        $controllers = (string) $this->client->getCrawler()->filter('.sc-player')->attr('data-controller');
        self::assertStringContainsString('live', $controllers);
        self::assertStringContainsString('shellcraft-player', $controllers);
        self::assertSelectorCount(4, '.sc-levels__tab');
    }

    public function testUnknownModuleAndLessonAre404(): void
    {
        $this->client->loginUser($this->user);
        $this->client->request('GET', '/shellcraft/gibtsnicht');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/shellcraft/shell/gibtsnicht');
        self::assertResponseStatusCodeSame(404);
    }

    /** Jede Animation (anim:) hat ein Template, und jede Lektion mit Animation zeigt sie im Player. */
    public function testScienceAnimationsRender(): void
    {
        $twig = self::getContainer()->get('twig');
        foreach (\App\Tool\Shellcraft\Content\Step::ANIMS as $anim) {
            self::assertTrue($twig->getLoader()->exists('tool/shellcraft/anims/_'.$anim.'.html.twig'), $anim);
            self::assertStringContainsString('sc-sci', $twig->render('tool/shellcraft/anims/_'.$anim.'.html.twig'), $anim);
        }
        $this->client->loginUser($this->user);
        foreach (['/shellcraft/physics', '/shellcraft/chemistry', '/shellcraft/biology'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }

    public function testSettingsAreSaved(): void
    {
        $this->client->loginUser($this->user);
        $crawler = $this->client->request('GET', '/shellcraft/stats');
        $form = $crawler->filter('form.sc-settings')->form(['dailyGoal' => '15']);
        $form['showOnLeaderboard']->untick();
        $this->client->submit($form);
        self::assertResponseRedirects('/shellcraft/stats');

        $this->client->followRedirect();
        self::assertSelectorTextContains('.sc-goal', '/15');
    }
}

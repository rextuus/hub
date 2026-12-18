<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use App\Entity\User;
use App\Tool\Practice\Entity\ItemState;
use App\Tool\Practice\Entity\PracticeItem;
use App\Tool\Practice\Import\PracticeImporter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** /practice: nur Inhaber und Admins; Antworten und Haken landen im Verlauf; interne Notizen nur für Admins. */
final class PracticePagesTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        PracticeTestData::reset($this->em);
        self::getContainer()->get(PracticeImporter::class)->run(PracticeTestData::YAML, true);
    }

    public function testGuestsAndOrdinaryUsersAreKeptOut(): void
    {
        $this->client->request('GET', '/practice');
        self::assertResponseRedirects('/login');

        $this->client->loginUser($this->user([]));
        $this->client->request('GET', '/practice');
        self::assertResponseStatusCodeSame(403);
    }

    public function testOwnerSeesListWithoutInternalNotes(): void
    {
        $this->client->loginUser($this->user(['ROLE_PRACTICE']));
        $crawler = $this->client->request('GET', '/practice');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#item-coffee-machine .pr-row-title', 'Welche Kaffeemaschine');
        self::assertSelectorTextContains('.pr-area-title', 'Allgemein');
        self::assertStringNotContainsString('T-01', $crawler->html());
        self::assertSelectorNotExists('a[href="/practice?view=archive"]');
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testAdminSeesInternalNotesAndArchive(): void
    {
        $this->client->loginUser($this->user(['ROLE_ADMIN']));
        $this->client->request('GET', '/practice');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#item-coffee-machine .pr-internal', 'T-01 nur intern');
        self::assertSelectorExists('a[href="/practice?view=archive"]');
    }

    public function testOwnerAnswersAndTicksOff(): void
    {
        $this->client->loginUser($this->user(['ROLE_PRACTICE']));
        $crawler = $this->client->request('GET', '/practice');

        // Leere Antwort wird abgelehnt, Stand bleibt offen
        $form = $crawler->filter('#item-coffee-machine form')->selectButton('Senden')->form();
        $this->client->submit($form, ['body' => '  ']);
        self::assertResponseStatusCodeSame(303);
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.pr-flash--danger', 'Textfeld');

        $form = $crawler->filter('#item-coffee-machine form')->selectButton('Senden')->form();
        $this->client->submit($form, ['body' => 'Eine rote mit Milchschäumer.']);
        self::assertResponseStatusCodeSame(303);
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.pr-flash--success', 'Antwort');

        $form = $crawler->filter('#item-water-plants form')->selectButton('✓ Erledigt')->form();
        $this->client->submit($form);

        $this->em->clear();
        $coffee = $this->item('coffee-machine');
        self::assertSame(ItemState::Answered, $coffee->getState());
        self::assertSame('Eine rote mit Milchschäumer.', $coffee->getEntries()->first()->getBody());
        self::assertStringStartsWith('Inhaberin', $coffee->getEntries()->first()->getAuthorName());
        self::assertSame(ItemState::Done, $this->item('water-plants')->getState());

        // Erledigtes erscheint nicht mehr unter „Offen“, aber unter „Erledigt“
        $this->client->request('GET', '/practice');
        self::assertSelectorNotExists('#item-coffee-machine');
        $this->client->request('GET', '/practice?view=closed');
        self::assertSelectorTextContains('#item-coffee-machine', 'Eine rote mit Milchschäumer.');
    }

    public function testOwnerCannotUseAdminActionsOrForgeCsrf(): void
    {
        $this->client->loginUser($this->user(['ROLE_PRACTICE']));
        $crawler = $this->client->request('GET', '/practice');
        $token = $crawler->filter('#item-coffee-machine input[name="_token"]')->attr('value');

        $this->client->request('POST', '/practice/items/coffee-machine', ['_token' => $token, 'action' => 'archive']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.pr-flash--danger', 'nur für Admins');

        $this->client->request('POST', '/practice/items/coffee-machine', ['_token' => 'falsch', 'action' => 'answer', 'body' => 'x']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.pr-flash--danger', 'zu lange offen');

        $this->em->clear();
        $coffee = $this->item('coffee-machine');
        self::assertFalse($coffee->isArchived());
        self::assertTrue($coffee->getEntries()->isEmpty());
    }

    public function testLoginSendsOwnersToTheirList(): void
    {
        $this->client->loginUser($this->user(['ROLE_PRACTICE']));
        $this->client->request('GET', '/login');
        self::assertResponseRedirects('/practice');
    }

    /** @param list<string> $roles */
    private function user(array $roles): User
    {
        $user = (new User())->setEmail(PracticeTestData::EMAIL_PREFIX.bin2hex(random_bytes(4)).'@example.test')
            ->setDisplayName('Inhaberin '.bin2hex(random_bytes(3)))->setPassword('x')->setRoles($roles);
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function item(string $key): PracticeItem
    {
        $item = $this->em->getRepository(PracticeItem::class)->findOneBy(['key' => $key]);
        self::assertNotNull($item, $key);

        return $item;
    }
}

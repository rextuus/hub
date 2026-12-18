<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use App\Entity\User;
use App\Tool\Practice\Entity\PracticeSecret;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Passwörter teilen: nur mit Login, genau einmal, nicht vom Absender selbst, danach ist das Chiffrat weg. */
final class PracticeSecretTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        PracticeTestData::reset($this->em);
    }

    public function testRevealOnceByTheOtherSide(): void
    {
        $sender = $this->user(['ROLE_ADMIN']);
        $receiver = $this->user(['ROLE_PRACTICE']);

        $this->client->loginUser($sender);
        $id = $this->create(['label' => 'WLAN Test', 'ciphertext' => 'QUJDREVGR0g', 'iv' => 'AAAAAAAAAAAAAAAA', 'lifetime' => '1 day']);

        // Absender kann es nicht selbst abholen (sonst wäre es weg)
        $this->reveal($id);
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($receiver);
        $crawler = $this->client->request('GET', '/practice/secrets/'.$id);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'WLAN Test');
        self::assertResponseHeaderSame('Referrer-Policy', 'no-referrer');

        $this->reveal($id, $crawler->filter('[data-practice-secret-token-value]')->attr('data-practice-secret-token-value'));
        self::assertResponseIsSuccessful();
        self::assertSame(['ciphertext' => 'QUJDREVGR0g', 'iv' => 'AAAAAAAAAAAAAAAA'], json_decode((string) $this->client->getResponse()->getContent(), true));

        $this->reveal($id);
        self::assertResponseStatusCodeSame(410);

        $this->em->clear();
        $secret = $this->em->find(PracticeSecret::class, $id);
        self::assertNull($secret->getCiphertext());
        self::assertNotNull($secret->getViewedAt());
        self::assertStringStartsWith('Inhaberin', (string) $secret->getViewedByName());
    }

    public function testRejectsBadInputAndGuests(): void
    {
        $this->client->request('GET', '/practice/secrets');
        self::assertResponseRedirects('/login');

        $this->client->loginUser($this->user(['ROLE_PRACTICE']));
        $this->client->request('GET', '/practice/secrets');
        self::assertResponseIsSuccessful();

        $this->create(['ciphertext' => 'kein base64!', 'iv' => 'AAAAAAAAAAAAAAAA', 'lifetime' => '1 day'], 422);
        $this->create(['ciphertext' => 'QUJD', 'iv' => 'AAAAAAAAAAAAAAAA', 'lifetime' => '1 year'], 422);
        $this->client->request('POST', '/practice/secrets', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['_token' => 'falsch', 'ciphertext' => 'QUJD', 'iv' => 'AAAAAAAAAAAAAAAA', 'lifetime' => '1 day']));
        self::assertResponseStatusCodeSame(403);
    }

    /** @param array<string, string> $payload */
    private function create(array $payload, int $expected = 201): string
    {
        $crawler = $this->client->request('GET', '/practice/secrets');
        $token = $crawler->filter('[data-practice-secret-token-value]')->attr('data-practice-secret-token-value');
        $this->client->request('POST', '/practice/secrets', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['_token' => $token, ...$payload]));
        self::assertResponseStatusCodeSame($expected);

        return (string) (json_decode((string) $this->client->getResponse()->getContent(), true)['id'] ?? '');
    }

    private function reveal(string $id, ?string $token = null): void
    {
        if (null === $token) {
            $crawler = $this->client->request('GET', '/practice/secrets');
            $token = $crawler->filter('[data-practice-secret-token-value]')->attr('data-practice-secret-token-value');
        }
        $this->client->request('POST', '/practice/secrets/'.$id.'/reveal', server: ['HTTP_X_CSRF_TOKEN' => $token]);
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
}

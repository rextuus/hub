<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use App\Entity\User;
use App\Tool\Practice\Entity\PracticeApiToken;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** /api/practice: nur mit gültigem Token, und ein Token öffnet nichts außer der API. */
final class PracticeApiTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private string $token;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        PracticeTestData::reset($this->em);
        $this->token = PracticeApiToken::generate();
        $this->em->persist(new PracticeApiToken('test', $this->token, new \DateTimeImmutable()));
        $this->em->flush();
    }

    public function testRejectsMissingWrongAndRevokedTokens(): void
    {
        $this->client->request('GET', '/api/practice/export');
        self::assertResponseStatusCodeSame(401);

        $this->client->request('GET', '/api/practice/export', server: ['HTTP_AUTHORIZATION' => 'Bearer '.PracticeApiToken::generate()]);
        self::assertResponseStatusCodeSame(401);

        $stored = $this->em->getRepository(PracticeApiToken::class)->findOneBy(['name' => 'test']);
        $stored->revoke(new \DateTimeImmutable());
        $this->em->flush();
        $this->client->request('GET', '/api/practice/export', server: $this->auth());
        self::assertResponseStatusCodeSame(401);
    }

    public function testSessionLoginDoesNotOpenTheApi(): void
    {
        $admin = (new User())->setEmail(PracticeTestData::EMAIL_PREFIX.bin2hex(random_bytes(4)).'@example.test')->setPassword('x')->setRoles(['ROLE_ADMIN']);
        $this->em->persist($admin);
        $this->em->flush();
        $this->client->loginUser($admin);
        // Erst eine normale Seite: Danach trägt nur noch das Sitzungs-Cookie den Login (loginUser legt den Token
        // seit Symfony 8.1.15 zusätzlich direkt in den Token-Speicher, das gälte sonst auch für die nächste Anfrage).
        $this->client->request('GET', '/practice');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/practice/export');
        self::assertResponseStatusCodeSame(401);
    }

    public function testTokenDoesNotOpenPagesOrAdmin(): void
    {
        foreach (['/practice', '/admin'] as $url) {
            $this->client->request('GET', $url, server: $this->auth());
            self::assertResponseRedirects('/login', null, $url);
        }
    }

    public function testPreviewApplyAndExport(): void
    {
        $this->client->request('POST', '/api/practice/import', server: $this->auth(), content: PracticeTestData::YAML);
        self::assertResponseIsSuccessful();
        $preview = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertFalse($preview['applied']);
        self::assertCount(3, $preview['created']);
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));

        $this->client->request('POST', '/api/practice/import?apply=1', server: $this->auth(), content: PracticeTestData::YAML);
        self::assertResponseIsSuccessful();
        self::assertTrue(json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['applied']);

        $this->client->request('GET', '/api/practice/export', server: $this->auth());
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/markdown; charset=UTF-8');
        $markdown = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('### coffee-machine · Welche Kaffeemaschine steht in der Küche?', $markdown);
        self::assertStringContainsString('intern: T-01 nur intern', $markdown);
        self::assertStringContainsString('noch keine Reaktion', $markdown);

        $this->client->request('GET', '/api/practice/export?format=json', server: $this->auth());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['coffee-machine', 'water-plants', 'printer-notice'], array_column($data['items'], 'key'));

        $stored = $this->em->getRepository(PracticeApiToken::class)->findOneBy(['name' => 'test']);
        $this->em->refresh($stored);
        self::assertNotNull($stored->getLastUsedAt());
    }

    public function testInvalidListReturnsErrors(): void
    {
        $this->client->request('POST', '/api/practice/import?apply=1', server: $this->auth(), content: "areas: []\nitems:\n  - key: Bad Key\n");
        self::assertResponseStatusCodeSame(422);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertFalse($data['applied']);
        self::assertNotEmpty($data['errors']);
    }

    /** @return array<string, string> */
    private function auth(): array
    {
        return ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token];
    }
}

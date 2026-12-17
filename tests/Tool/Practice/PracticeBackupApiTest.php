<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use App\Tool\Practice\Entity\PracticeApiToken;
use App\Tool\Practice\Service\BackupStore;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** /api/practice/backups: nur Backup-Token, nur age-Dateien mit passender Prüfsumme, kein Löschen. */
final class PracticeBackupApiTest extends WebTestCase
{
    private KernelBrowser $client;
    private string $backupToken;
    private string $syncToken;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        PracticeTestData::reset($em);
        $this->backupToken = PracticeApiToken::generate();
        $this->syncToken = PracticeApiToken::generate();
        $em->persist(new PracticeApiToken('b', $this->backupToken, new \DateTimeImmutable(), PracticeApiToken::SCOPE_BACKUP));
        $em->persist(new PracticeApiToken('s', $this->syncToken, new \DateTimeImmutable(), PracticeApiToken::SCOPE_SYNC));
        $em->flush();
    }

    public function testUploadListAndDownload(): void
    {
        $data = BackupStore::AGE_HEADER."-> X25519 test\n".random_bytes(2000);
        $this->upload($data, hash('sha256', $data));
        self::assertResponseStatusCodeSame(201);
        $created = $this->json();
        self::assertSame(\strlen($data), $created['size']);

        $this->client->request('GET', '/api/practice/backups', server: $this->auth($this->backupToken));
        self::assertResponseIsSuccessful();
        self::assertSame([$created['id']], array_column($this->json(), 'id'));

        $this->client->request('GET', '/api/practice/backups/latest', server: $this->auth($this->backupToken));
        self::assertResponseIsSuccessful();
        self::assertSame($data, $this->client->getResponse()->getContent());
        self::assertResponseHeaderSame('X-Content-SHA256', hash('sha256', $data));
    }

    public function testRejectsPlaintextAndBrokenTransfers(): void
    {
        $plain = "praxis-security/docs/befunde.md\0\0\0";
        $this->upload($plain, hash('sha256', $plain));
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('keine age-verschlüsselte', $this->json()['error']);

        $data = BackupStore::AGE_HEADER.'abc';
        $this->upload($data, hash('sha256', 'anders'));
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Prüfsumme', $this->json()['error']);
    }

    public function testTokensAreSeparatedAndNothingCanBeDeleted(): void
    {
        $data = BackupStore::AGE_HEADER.'x';
        $this->upload($data, hash('sha256', $data), $this->syncToken);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/practice/export', server: $this->auth($this->backupToken));
        self::assertResponseStatusCodeSame(403);

        $this->upload($data, hash('sha256', $data));
        $id = $this->json()['id'];
        $this->client->request('DELETE', '/api/practice/backups/'.$id, server: $this->auth($this->backupToken));
        self::assertResponseStatusCodeSame(405);
    }

    private function upload(string $data, string $sha256, ?string $token = null): void
    {
        $this->client->request('POST', '/api/practice/backups', server: [
            ...$this->auth($token ?? $this->backupToken),
            'CONTENT_TYPE' => 'application/octet-stream',
            'HTTP_X_CONTENT_SHA256' => $sha256,
        ], content: $data);
    }

    /** @return array<mixed> */
    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, string> */
    private function auth(string $token): array
    {
        return ['HTTP_AUTHORIZATION' => 'Bearer '.$token];
    }
}

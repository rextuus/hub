<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

use App\Tool\Practice\Repository\PracticeApiTokenRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Zugang für die Skripte in praxis-security (/api/practice). Gespeichert wird nur der SHA-256 des Tokens; der Token
 * selbst wird einmal von app:practice:token angezeigt. Jeder Token hat genau einen Bereich:
 * - sync:   Liste abgleichen und Antworten holen (ROLE_PRACTICE_API)
 * - backup: verschlüsselte Sicherungen hochladen und holen (ROLE_PRACTICE_BACKUP), nie löschen
 */
#[ORM\Entity(repositoryClass: PracticeApiTokenRepository::class)]
#[ORM\Table(name: 'practice_api_token')]
#[ORM\UniqueConstraint(name: 'UNIQ_PRACTICE_API_TOKEN_HASH', fields: ['tokenHash'])]
class PracticeApiToken
{
    public const string PREFIX = 'pt_';
    public const string SCOPE_SYNC = 'sync';
    public const string SCOPE_BACKUP = 'backup';
    public const array SCOPES = [self::SCOPE_SYNC, self::SCOPE_BACKUP];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 64, options: ['fixed' => true])]
    private string $tokenHash;

    #[ORM\Column(length: 20, options: ['default' => self::SCOPE_SYNC])]
    private string $scope;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    public function __construct(string $name, string $plainToken, \DateTimeImmutable $createdAt, string $scope = self::SCOPE_SYNC)
    {
        if (!\in_array($scope, self::SCOPES, true)) {
            throw new \InvalidArgumentException('Unbekannter Bereich: '.$scope);
        }
        $this->scope = $scope;
        $this->name = $name;
        $this->tokenHash = self::hash($plainToken);
        $this->createdAt = $createdAt;
    }

    /** Neuer Token: Präfix + 256 Bit Zufall (hex). */
    public static function generate(): string
    {
        return self::PREFIX.bin2hex(random_bytes(32));
    }

    public static function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function markUsed(\DateTimeImmutable $now): static
    {
        $this->lastUsedAt = $now;

        return $this;
    }

    public function getRevokedAt(): ?\DateTimeImmutable
    {
        return $this->revokedAt;
    }

    public function isRevoked(): bool
    {
        return null !== $this->revokedAt;
    }

    public function revoke(\DateTimeImmutable $now): static
    {
        $this->revokedAt ??= $now;

        return $this;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}

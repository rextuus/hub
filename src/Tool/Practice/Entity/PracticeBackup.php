<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

use App\Tool\Practice\Repository\PracticeBackupRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Eine verschlüsselte Sicherung von praxis-security (scripts/backup.sh). Der Hub kennt den Inhalt nicht: Das Skript
 * verschlüsselt mit age an einen öffentlichen Schlüssel, der private liegt nur beim Admin. Die Daten selbst stehen
 * in PracticeBackupData, damit Listen keine Megabytes laden.
 */
#[ORM\Entity(repositoryClass: PracticeBackupRepository::class)]
#[ORM\Table(name: 'practice_backup')]
#[ORM\Index(name: 'IDX_PRACTICE_BACKUP_CREATED', fields: ['createdAt'])]
class PracticeBackup
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private int $sizeBytes;

    /** SHA-256 der verschlüsselten Datei (Prüfsumme beim Hoch- und Herunterladen). */
    #[ORM\Column(type: Types::STRING, length: 64, options: ['fixed' => true])]
    private string $sha256;

    public function __construct(\DateTimeImmutable $createdAt, int $sizeBytes, string $sha256)
    {
        $this->createdAt = $createdAt;
        $this->sizeBytes = $sizeBytes;
        $this->sha256 = $sha256;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getSizeBytes(): int
    {
        return $this->sizeBytes;
    }

    public function getSha256(): string
    {
        return $this->sha256;
    }

    /** @return array{id: ?int, created_at: string, size: int, sha256: string} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'created_at' => $this->createdAt->format(\DATE_ATOM), 'size' => $this->sizeBytes, 'sha256' => $this->sha256];
    }

    public function __toString(): string
    {
        return '#'.$this->id.' · '.$this->createdAt->format('d.m.Y H:i');
    }
}

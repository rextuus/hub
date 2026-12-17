<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

use App\Entity\User;
use App\Tool\Practice\Repository\PracticeEntryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Ein Eintrag im Verlauf: Antwort, Haken, Rückfrage oder Änderung per Import. Wird nie bearbeitet. */
#[ORM\Entity(repositoryClass: PracticeEntryRepository::class)]
#[ORM\Table(name: 'practice_entry')]
class PracticeEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'entries')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private PracticeItem $item;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $author;

    /** Name zum Zeitpunkt des Eintrags, bleibt lesbar, auch wenn das Konto später gelöscht wird. „System“ beim Import. */
    #[ORM\Column(length: 80)]
    private string $authorName;

    #[ORM\Column(length: 20, enumType: EntryKind::class)]
    private EntryKind $kind;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $body;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(PracticeItem $item, ?User $author, EntryKind $kind, ?string $body, \DateTimeImmutable $createdAt)
    {
        $this->item = $item;
        $this->author = $author;
        $this->authorName = null === $author ? 'System' : mb_substr($author->getPublicName(), 0, 80);
        $this->kind = $kind;
        $this->body = $body;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getItem(): PracticeItem
    {
        return $this->item;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function getAuthorName(): string
    {
        return $this->authorName;
    }

    public function getKind(): EntryKind
    {
        return $this->kind;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

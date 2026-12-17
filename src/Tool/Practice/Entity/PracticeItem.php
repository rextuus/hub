<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

use App\Tool\Practice\Repository\PracticeItemRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Eine Frage, Aufgabe oder ein Hinweis für die Praxisinhaber. Inhalt (Titel, Text, Bereich, Frist, interne Notiz)
 * kommt nur per Import aus der YAML-Liste; Stand und Verlauf entstehen im Hub (PracticeBoard) und werden vom
 * Import nie überschrieben.
 */
#[ORM\Entity(repositoryClass: PracticeItemRepository::class)]
#[ORM\Table(name: 'practice_item')]
#[ORM\UniqueConstraint(name: 'UNIQ_PRACTICE_ITEM_KEY', fields: ['key'])]
class PracticeItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'item_key', length: 64)]
    private string $key;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private PracticeArea $area;

    #[ORM\Column(length: 20, enumType: ItemType::class)]
    private ItemType $type;

    #[ORM\Column(length: 200)]
    private string $title;

    #[ORM\Column(type: Types::TEXT)]
    private string $text = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dueDate = null;

    /** Nur für Admins sichtbar (Befund-Nummern, Stichworte). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $internalNote = null;

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column(length: 20, enumType: ItemState::class)]
    private ItemState $state = ItemState::Open;

    /** Frage wurde nach einer Antwort geändert oder es gibt eine Rückfrage: Hinweis „bitte prüfen“. */
    #[ORM\Column(options: ['default' => false])]
    private bool $needsReview = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $archivedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $lastActivityAt;

    /** @var Collection<int, PracticeEntry> */
    #[ORM\OneToMany(targetEntity: PracticeEntry::class, mappedBy: 'item', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $entries;

    public function __construct(string $key, PracticeArea $area, ItemType $type, string $title, \DateTimeImmutable $now)
    {
        $this->key = $key;
        $this->area = $area;
        $this->type = $type;
        $this->title = $title;
        $this->createdAt = $now;
        $this->lastActivityAt = $now;
        $this->entries = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getArea(): PracticeArea
    {
        return $this->area;
    }

    public function setArea(PracticeArea $area): static
    {
        $this->area = $area;

        return $this;
    }

    public function getType(): ItemType
    {
        return $this->type;
    }

    public function setType(ItemType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function setText(string $text): static
    {
        $this->text = $text;

        return $this;
    }

    public function getDueDate(): ?\DateTimeImmutable
    {
        return $this->dueDate;
    }

    public function setDueDate(?\DateTimeImmutable $dueDate): static
    {
        $this->dueDate = $dueDate;

        return $this;
    }

    public function getInternalNote(): ?string
    {
        return $this->internalNote;
    }

    public function setInternalNote(?string $internalNote): static
    {
        $this->internalNote = $internalNote;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getState(): ItemState
    {
        return $this->state;
    }

    public function setState(ItemState $state): static
    {
        $this->state = $state;

        return $this;
    }

    public function isNeedsReview(): bool
    {
        return $this->needsReview;
    }

    public function setNeedsReview(bool $needsReview): static
    {
        $this->needsReview = $needsReview;

        return $this;
    }

    public function getArchivedAt(): ?\DateTimeImmutable
    {
        return $this->archivedAt;
    }

    public function isArchived(): bool
    {
        return null !== $this->archivedAt;
    }

    public function setArchivedAt(?\DateTimeImmutable $archivedAt): static
    {
        $this->archivedAt = $archivedAt;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastActivityAt(): \DateTimeImmutable
    {
        return $this->lastActivityAt;
    }

    /** @return Collection<int, PracticeEntry> */
    public function getEntries(): Collection
    {
        return $this->entries;
    }

    public function addEntry(PracticeEntry $entry): static
    {
        $this->entries->add($entry);
        $this->lastActivityAt = $entry->getCreatedAt();

        return $this;
    }

    /** Offen und Frist innerhalb der nächsten $days Tage (oder überschritten). */
    public function isDueWithin(\DateTimeImmutable $today, int $days): bool
    {
        return $this->state->isOpen() && null !== $this->dueDate && $this->dueDate <= $today->modify(\sprintf('+%d days', $days));
    }

    public function isOverdue(\DateTimeImmutable $today): bool
    {
        return $this->state->isOpen() && null !== $this->dueDate && $this->dueDate < $today;
    }

    public function __toString(): string
    {
        return $this->title;
    }
}

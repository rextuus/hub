<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Entity;

use App\Entity\User;
use App\Tool\Shellcraft\Repository\ShellcraftCardRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Wiederholungsstand einer Aufgabe (Leitner-Kästen 1–5). Auf Anhieb richtig = ein Kasten höher, sonst zurück in
 * Kasten 1. Wieder fällig nach CARD_INTERVALS Tagen.
 */
#[ORM\Entity(repositoryClass: ShellcraftCardRepository::class)]
#[ORM\Table(name: 'shellcraft_card')]
#[ORM\UniqueConstraint(name: 'uniq_shellcraft_card', columns: ['user_id', 'exercise_id'])]
#[ORM\Index(name: 'idx_shellcraft_card_due', columns: ['user_id', 'due_at'])]
class ShellcraftCard
{
    public const int MAX_BOX = 5;

    /** Tage bis zur nächsten Wiederholung je Kasten. */
    public const array INTERVALS = [1 => 1, 2 => 2, 3 => 4, 4 => 8, 5 => 16];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 190)]
    private string $exerciseId;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $box = 1;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $dueAt;

    #[ORM\Column]
    private int $timesCorrect = 0;

    #[ORM\Column]
    private int $timesWrong = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $lastAnsweredAt;

    public function __construct(User $user, string $exerciseId, \DateTimeImmutable $today)
    {
        $this->user = $user;
        $this->exerciseId = $exerciseId;
        $this->dueAt = $today;
        $this->lastAnsweredAt = $today;
    }

    /** Ergebnis eintragen: $today ist der heutige Tag (00:00, Europe/Berlin). */
    public function answer(bool $knewIt, \DateTimeImmutable $today, \DateTimeImmutable $now): void
    {
        if ($knewIt) {
            $this->box = min(self::MAX_BOX, $this->box + 1);
            ++$this->timesCorrect;
        } else {
            $this->box = 1;
            ++$this->timesWrong;
        }
        $this->dueAt = $today->modify('+'.self::INTERVALS[$this->box].' days');
        $this->lastAnsweredAt = $now;
    }

    public function isDue(\DateTimeImmutable $today): bool
    {
        return $this->dueAt->format('Y-m-d') <= $today->format('Y-m-d');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getExerciseId(): string
    {
        return $this->exerciseId;
    }

    public function getBox(): int
    {
        return $this->box;
    }

    public function getDueAt(): \DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function getTimesCorrect(): int
    {
        return $this->timesCorrect;
    }

    public function getTimesWrong(): int
    {
        return $this->timesWrong;
    }

    public function getLastAnsweredAt(): \DateTimeImmutable
    {
        return $this->lastAnsweredAt;
    }
}

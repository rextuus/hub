<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Entity;

use App\Entity\User;
use App\Tool\Shellcraft\Repository\ShellcraftLessonProgressRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Stand einer Lektion: wo man gerade ist (zum Weitermachen) und ob/wie gut sie abgeschlossen wurde.
 * Schnelle Übersicht ohne Aggregation über alle Antworten.
 */
#[ORM\Entity(repositoryClass: ShellcraftLessonProgressRepository::class)]
#[ORM\Table(name: 'shellcraft_lesson_progress')]
#[ORM\UniqueConstraint(name: 'uniq_shellcraft_lesson_progress', columns: ['user_id', 'lesson_id'])]
class ShellcraftLessonProgress
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 120)]
    private string $lessonId;

    /** Index des aktuellen Schritts im Player (0 = die vier Erklär-Stufen). */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $currentStep = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    /** Bester Durchlauf: Aufgaben, die auf Anhieb und ohne Hinweis richtig waren. */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $bestScore = 0;

    /** Wenigstens ein Durchlauf ganz ohne Fehler und ohne Hinweis. */
    #[ORM\Column]
    private bool $perfect = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct(User $user, string $lessonId, \DateTimeImmutable $now)
    {
        $this->user = $user;
        $this->lessonId = $lessonId;
        $this->startedAt = $now;
        $this->updatedAt = $now;
    }

    public function moveTo(int $step, \DateTimeImmutable $now): void
    {
        $this->currentStep = max(0, $step);
        $this->updatedAt = $now;
    }

    public function complete(int $score, bool $perfect, \DateTimeImmutable $now): void
    {
        $this->completedAt ??= $now;
        $this->bestScore = max($this->bestScore, $score);
        $this->perfect = $this->perfect || $perfect;
        $this->currentStep = 0;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getLessonId(): string
    {
        return $this->lessonId;
    }

    public function getCurrentStep(): int
    {
        return $this->currentStep;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function isCompleted(): bool
    {
        return null !== $this->completedAt;
    }

    public function getBestScore(): int
    {
        return $this->bestScore;
    }

    public function isPerfect(): bool
    {
        return $this->perfect;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}

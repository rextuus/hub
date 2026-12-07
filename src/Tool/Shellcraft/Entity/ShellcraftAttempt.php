<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Entity;

use App\Entity\User;
use App\Tool\Shellcraft\Repository\ShellcraftAttemptRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Protokoll jeder geprüften Antwort (auch falscher). Quelle für Statistik, Wochen-Rangliste (Summe von xp) und
 * Abzeichen. Inhalte sind keine Entities: exerciseId/lessonId sind die String-IDs aus content/shellcraft/.
 */
#[ORM\Entity(repositoryClass: ShellcraftAttemptRepository::class)]
#[ORM\Table(name: 'shellcraft_attempt')]
#[ORM\Index(name: 'idx_shellcraft_attempt_user_time', columns: ['user_id', 'created_at'])]
#[ORM\Index(name: 'idx_shellcraft_attempt_user_exercise', columns: ['user_id', 'exercise_id'])]
class ShellcraftAttempt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 190)]
    private string $exerciseId;

    #[ORM\Column(length: 120)]
    private string $lessonId;

    #[ORM\Column(type: Types::TEXT)]
    private string $answer;

    #[ORM\Column]
    private bool $correct;

    #[ORM\Column]
    private bool $usedHint = false;

    /** „Lösung zeigen“ gedrückt: zählt als nicht gewusst. */
    #[ORM\Column]
    private bool $revealed = false;

    /** Für diese Antwort vergebene Punkte (Wochen-Rangliste). */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $xp = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, string $exerciseId, string $lessonId, string $answer, bool $correct, \DateTimeImmutable $createdAt)
    {
        $this->user = $user;
        $this->exerciseId = $exerciseId;
        $this->lessonId = $lessonId;
        $this->answer = mb_substr($answer, 0, 20000);
        $this->correct = $correct;
        $this->createdAt = $createdAt;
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

    public function getLessonId(): string
    {
        return $this->lessonId;
    }

    public function getAnswer(): string
    {
        return $this->answer;
    }

    public function isCorrect(): bool
    {
        return $this->correct;
    }

    public function isUsedHint(): bool
    {
        return $this->usedHint;
    }

    public function setUsedHint(bool $usedHint): static
    {
        $this->usedHint = $usedHint;

        return $this;
    }

    public function isRevealed(): bool
    {
        return $this->revealed;
    }

    public function setRevealed(bool $revealed): static
    {
        $this->revealed = $revealed;

        return $this;
    }

    public function getXp(): int
    {
        return $this->xp;
    }

    public function setXp(int $xp): static
    {
        $this->xp = $xp;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

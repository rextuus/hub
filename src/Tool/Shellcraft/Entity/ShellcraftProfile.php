<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Entity;

use App\Entity\User;
use App\Tool\Shellcraft\Repository\ShellcraftProfileRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Zähler und Einstellungen eines Benutzers in Shellcraft (1:1 zum User, angelegt beim ersten Besuch). */
#[ORM\Entity(repositoryClass: ShellcraftProfileRepository::class)]
#[ORM\Table(name: 'shellcraft_profile')]
class ShellcraftProfile
{
    public const int DEFAULT_DAILY_GOAL = 10;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column]
    private int $xp = 0;

    #[ORM\Column]
    private int $streak = 0;

    #[ORM\Column]
    private int $longestStreak = 0;

    /** Letzter Tag (Europe/Berlin) mit einer gelösten Aufgabe. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastActiveDate = null;

    /** ISO-Woche (z. B. 2026-W49), in der der Streak-Schutz schon einen verpassten Tag verziehen hat. */
    #[ORM\Column(length: 8, nullable: true)]
    private ?string $freezeUsedWeek = null;

    /** Zuletzt gewählte Erklär-Stufe (1–4), mit der Lektionen beginnen. */
    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 1])]
    private int $explainLevel = 1;

    #[ORM\Column(options: ['default' => true])]
    private bool $showOnLeaderboard = true;

    #[ORM\Column(type: Types::SMALLINT, options: ['default' => self::DEFAULT_DAILY_GOAL])]
    private int $dailyGoal = self::DEFAULT_DAILY_GOAL;

    /** Popup „Fremdwort des Tages“ zeigen (abschaltbar in der Statistik). */
    #[ORM\Column(options: ['default' => true])]
    private bool $wordPopup = true;

    /** Tag (Europe/Berlin), an dem das Popup zuletzt kam – höchstens einmal am Tag. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $wordPopupOn = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, \DateTimeImmutable $now)
    {
        $this->user = $user;
        $this->createdAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getXp(): int
    {
        return $this->xp;
    }

    public function addXp(int $xp): static
    {
        $this->xp += max(0, $xp);

        return $this;
    }

    public function getStreak(): int
    {
        return $this->streak;
    }

    public function setStreak(int $streak): static
    {
        $this->streak = $streak;
        $this->longestStreak = max($this->longestStreak, $streak);

        return $this;
    }

    public function getLongestStreak(): int
    {
        return $this->longestStreak;
    }

    public function getLastActiveDate(): ?\DateTimeImmutable
    {
        return $this->lastActiveDate;
    }

    public function setLastActiveDate(?\DateTimeImmutable $date): static
    {
        $this->lastActiveDate = $date;

        return $this;
    }

    public function getFreezeUsedWeek(): ?string
    {
        return $this->freezeUsedWeek;
    }

    public function setFreezeUsedWeek(?string $week): static
    {
        $this->freezeUsedWeek = $week;

        return $this;
    }

    public function getExplainLevel(): int
    {
        return $this->explainLevel;
    }

    public function setExplainLevel(int $level): static
    {
        $this->explainLevel = max(1, min(4, $level));

        return $this;
    }

    public function isShowOnLeaderboard(): bool
    {
        return $this->showOnLeaderboard;
    }

    public function setShowOnLeaderboard(bool $show): static
    {
        $this->showOnLeaderboard = $show;

        return $this;
    }

    public function getDailyGoal(): int
    {
        return $this->dailyGoal;
    }

    public function setDailyGoal(int $goal): static
    {
        $this->dailyGoal = max(1, min(100, $goal));

        return $this;
    }

    public function isWordPopup(): bool
    {
        return $this->wordPopup;
    }

    public function setWordPopup(bool $show): static
    {
        $this->wordPopup = $show;

        return $this;
    }

    public function getWordPopupOn(): ?\DateTimeImmutable
    {
        return $this->wordPopupOn;
    }

    public function setWordPopupOn(?\DateTimeImmutable $day): static
    {
        $this->wordPopupOn = $day;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function __toString(): string
    {
        return $this->user->getPublicName();
    }
}

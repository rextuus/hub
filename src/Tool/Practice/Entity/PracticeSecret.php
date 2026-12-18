<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

use App\Entity\User;
use App\Tool\Practice\Repository\PracticeSecretRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ein Passwort zum einmaligen Abholen. Ende-zu-Ende verschlüsselt: Der Browser verschlüsselt mit AES-256-GCM, der
 * Schlüssel steht nur im Link hinter dem # und kommt nie beim Server an. Hier liegen nur Chiffrat und IV, und auch
 * die nur bis zum ersten Öffnen oder Ablauf (SecretVault). Danach bleiben nur die Eckdaten (wer, wann) als Beleg.
 */
#[ORM\Entity(repositoryClass: PracticeSecretRepository::class)]
#[ORM\Table(name: 'practice_secret')]
#[ORM\Index(name: 'IDX_PRACTICE_SECRET_EXPIRES', fields: ['expiresAt'])]
class PracticeSecret
{
    /** Zufällige öffentliche ID (128 Bit hex), damit sich Links nicht durchzählen lassen. */
    #[ORM\Id]
    #[ORM\Column(length: 32, options: ['fixed' => true])]
    private string $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy;

    #[ORM\Column(length: 80)]
    private string $createdByName;

    /** Kurze Beschreibung im Klartext („WLAN Praxis“), nie das Passwort selbst. */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $label;

    /** base64url, null nach Abholen, Zurückziehen oder Ablauf. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $ciphertext;

    #[ORM\Column(length: 16, nullable: true)]
    private ?string $iv;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $viewedAt = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $viewedByName = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $withdrawnAt = null;

    public function __construct(User $createdBy, ?string $label, string $ciphertext, string $iv, \DateTimeImmutable $createdAt, \DateTimeImmutable $expiresAt)
    {
        $this->id = bin2hex(random_bytes(16));
        $this->createdBy = $createdBy;
        $this->createdByName = mb_substr($createdBy->getPublicName(), 0, 80);
        $this->label = $label;
        $this->ciphertext = $ciphertext;
        $this->iv = $iv;
        $this->createdAt = $createdAt;
        $this->expiresAt = $expiresAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function getCreatedByName(): string
    {
        return $this->createdByName;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getCiphertext(): ?string
    {
        return $this->ciphertext;
    }

    public function getIv(): ?string
    {
        return $this->iv;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getViewedAt(): ?\DateTimeImmutable
    {
        return $this->viewedAt;
    }

    public function getViewedByName(): ?string
    {
        return $this->viewedByName;
    }

    public function getWithdrawnAt(): ?\DateTimeImmutable
    {
        return $this->withdrawnAt;
    }

    public function isCreatedBy(User $user): bool
    {
        return null !== $this->createdBy && $this->createdBy->getId() === $user->getId();
    }

    /** waiting | viewed | withdrawn | expired */
    public function status(\DateTimeImmutable $now): string
    {
        return match (true) {
            null !== $this->viewedAt => 'viewed',
            null !== $this->withdrawnAt => 'withdrawn',
            $this->expiresAt <= $now || null === $this->ciphertext => 'expired',
            default => 'waiting',
        };
    }

    public function withdraw(\DateTimeImmutable $now): void
    {
        $this->ciphertext = null;
        $this->iv = null;
        $this->withdrawnAt = $now;
    }
}

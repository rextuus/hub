<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

use App\Tool\Practice\Repository\PracticeAreaRepository;
use Doctrine\ORM\Mapping as ORM;

/** Bereich der Liste (z. B. „Verträge und Dienstleister“). Kommt nur per Import (PracticeImporter). */
#[ORM\Entity(repositoryClass: PracticeAreaRepository::class)]
#[ORM\Table(name: 'practice_area')]
#[ORM\UniqueConstraint(name: 'UNIQ_PRACTICE_AREA_KEY', fields: ['key'])]
class PracticeArea
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'area_key', length: 64)]
    private string $key;

    #[ORM\Column(length: 120)]
    private string $title;

    #[ORM\Column]
    private int $position = 0;

    public function __construct(string $key, string $title)
    {
        $this->key = $key;
        $this->title = $title;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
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

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function __toString(): string
    {
        return $this->title;
    }
}

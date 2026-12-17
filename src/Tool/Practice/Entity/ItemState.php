<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

/** Stand eines Punkts aus Sicht der Inhaber. Archiviert ist unabhängig davon (PracticeItem::$archivedAt). */
enum ItemState: string
{
    case Open = 'open';
    case Answered = 'answered';
    case Done = 'done';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'offen',
            self::Answered => 'beantwortet',
            self::Done => 'erledigt',
            self::NotApplicable => 'betrifft uns nicht',
        };
    }

    public function isOpen(): bool
    {
        return self::Open === $this;
    }
}

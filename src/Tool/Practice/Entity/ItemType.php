<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

/** Was von den Inhabern erwartet wird. */
enum ItemType: string
{
    /** Eine Antwort. */
    case Question = 'question';
    /** Etwas erledigen und abhaken. */
    case Task = 'task';
    /** Zur Kenntnis nehmen („gelesen“). */
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Question => 'Frage',
            self::Task => 'Aufgabe',
            self::Info => 'Hinweis',
        };
    }
}

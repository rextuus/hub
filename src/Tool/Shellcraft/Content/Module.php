<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

/** Ein Modul (Eintrag in content/shellcraft/modules.yaml) mit seinen Lektionen in empfohlener Reihenfolge. */
final readonly class Module
{
    public const string TERMINAL = 'terminal';
    public const string WISSEN = 'wissen';
    public const string MATHE = 'mathe';
    public const string SPRACHE = 'sprache';
    public const string NATUR = 'natur';
    public const array AREAS = [self::TERMINAL, self::WISSEN, self::MATHE, self::SPRACHE, self::NATUR];

    /**
     * Bereiche, in denen eine Lektion eine **Führung** ist (entschieden 09.12.2026): Das Erklären steht im
     * Vordergrund, die Aufgaben stehen gesammelt am Ende und sind Bonus – man kann die Lektion nach der Führung
     * abschließen. Mathe gehört bewusst nicht dazu, dort ist das Rechnen der Zweck.
     */
    public const array TOUR_AREAS = [self::NATUR];

    /** @param list<Lesson> $lessons */
    public function __construct(
        public string $id,
        public string $title,
        public string $description,
        public string $icon,
        public string $color,
        public int $position,
        public array $lessons,
        public string $area = self::TERMINAL,
    ) {
    }

    /** Führung statt Abfrage: Aufgaben am Ende, freiwillig (TOUR_AREAS). */
    public function isTour(): bool
    {
        return \in_array($this->area, self::TOUR_AREAS, true);
    }

    public function lesson(string $slug): ?Lesson
    {
        foreach ($this->lessons as $lesson) {
            if ($lesson->slug === $slug) {
                return $lesson;
            }
        }

        return null;
    }

    public function exerciseCount(): int
    {
        return array_sum(array_map(static fn (Lesson $l): int => \count($l->exercises()), $this->lessons));
    }
}

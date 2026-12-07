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

<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

/**
 * Eine Lektion (eine YAML-Datei). Vor den Schritten steht immer die Erklärung des Themas in vier Stufen
 * (Lesson::LEVEL_NAMES); der Player zeigt sie als ersten Schritt (Step::LEVELS).
 */
final readonly class Lesson
{
    /** Die vier Erklär-Stufen, von „kein IT-Wissen“ bis Experte. */
    public const array LEVEL_NAMES = [
        1 => 'Ganz ohne Vorwissen',
        2 => 'Einsteiger',
        3 => 'Fortgeschritten',
        4 => 'Experte',
    ];

    /** Untertitel je Stufe und Bereich (Module::AREAS). */
    public const array LEVEL_HINTS = [
        Module::TERMINAL => [
            1 => 'Für alle, die noch nie ein Terminal gesehen haben – mit Vergleichen aus dem Alltag.',
            2 => 'Die Grundlagen, damit du den Befehl sicher benutzen kannst.',
            3 => 'Mehr Schalter, typische Kombinationen und Stolperfallen.',
            4 => 'Hintergründe, Randfälle und was Profis wissen.',
        ],
        Module::WISSEN => [
            1 => 'Ohne Fachbegriffe – mit Vergleichen aus dem Alltag.',
            2 => 'Die Begriffe und der Ablauf, damit du mitreden kannst.',
            3 => 'Wie es im Detail funktioniert, mit typischen Fehlern.',
            4 => 'Hintergründe, Randfälle und was Profis wissen.',
        ],
        Module::MATHE => [
            1 => 'Ohne Formeln vorweg – mit Vergleichen aus dem Alltag.',
            2 => 'Die Regeln und Formeln, die du für die Aufgaben brauchst.',
            3 => 'Mehr Werkzeuge, typische Aufgaben und Stolperfallen.',
            4 => 'Hintergründe, Herleitungen und Stoff für Fortgeschrittene.',
        ],
        Module::SPRACHE => [
            1 => 'Die Wörter in Alltagssprache – was sie meinen, ganz ohne Fachbegriffe.',
            2 => 'Bedeutung und ein Beispielsatz zu jedem Wort.',
            3 => 'Herkunft, Wortfamilie und womit man sie leicht verwechselt.',
            4 => 'Ton und Feinheiten – und wann man das Wort besser lässt.',
        ],
        Module::NATUR => [
            1 => 'Ohne Formeln – mit einem Beispiel aus dem Alltag.',
            2 => 'Die Begriffe und wie es abläuft, damit du es erklären kannst.',
            3 => 'Genauer hingeschaut: Zahlen, Formeln und typische Missverständnisse.',
            4 => 'Was die Forschung heute weiß – und was noch offen ist.',
        ],
    ];

    /**
     * @param array<int, string> $levels Markdown je Stufe 1–4
     * @param list<Step>         $steps
     */
    public function __construct(
        public string $id,
        public string $moduleId,
        public string $slug,
        public string $title,
        public string $summary,
        public array $levels,
        public array $steps,
        public string $file,
    ) {
    }

    /** Alle Schritte, die der Player zeigt: zuerst die vier Stufen, dann die Schritte aus der Datei. */
    public function playSteps(): array
    {
        return [new Step(Step::LEVELS, $this->id), ...$this->steps];
    }

    /**
     * Führung (Module::isTour()): Index des ersten Bonus-Schritts in playSteps() – null, wenn die Lektion keine
     * Aufgaben hat. In einer Führung stehen alle Aufgaben am Ende, ab hier darf man abschließen.
     */
    public function bonusStart(): ?int
    {
        foreach ($this->steps as $i => $step) {
            if ($step->isExercise()) {
                return $i + 1; // playSteps() stellt die Stufen-Auswahl voran
            }
        }

        return null;
    }

    /** @return list<Step> */
    public function exercises(): array
    {
        return array_values(array_filter($this->steps, static fn (Step $s): bool => $s->isExercise()));
    }

    /** Grobe Dauer: eine halbe Minute je Erklärung, eine Minute je Aufgabe, mindestens zwei Minuten. */
    public function minutes(): int
    {
        $explains = \count($this->steps) - \count($this->exercises());

        return max(2, (int) ceil(\count($this->exercises()) + 0.5 * $explains + 1));
    }

    /** Führung: Dauer ohne die freiwilligen Bonusfragen. */
    public function tourMinutes(): int
    {
        $explains = \count($this->steps) - \count($this->exercises());

        return max(2, (int) ceil(0.5 * $explains + 1));
    }
}

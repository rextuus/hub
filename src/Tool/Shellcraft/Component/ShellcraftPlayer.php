<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Component;

use App\Entity\User;
use App\Tool\Shellcraft\Checker\AnswerChecker;
use App\Tool\Shellcraft\Checker\ShellTokenizer;
use App\Tool\Shellcraft\Content\ContentRepository;
use App\Tool\Shellcraft\Content\Lesson;
use App\Tool\Shellcraft\Content\Module;
use App\Tool\Shellcraft\Content\Step;
use App\Tool\Shellcraft\Math\NumberAnswer;
use App\Tool\Shellcraft\Service\BadgeService;
use App\Tool\Shellcraft\Service\Leveling;
use App\Tool\Shellcraft\Service\ProgressService;
use App\Tool\Shellcraft\Service\StatsService;
use App\Tool\Shellcraft\Service\WordService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Spielt eine Lektion (mode „lesson“), die fällige Wiederholung (mode „review“) oder eine Runde Fremdwörter
 * (mode „words“, WordService) Schritt für Schritt ab. `compact` ist die Variante im Popup „Fremdwort des Tages“.
 *
 * Nur `answer` ist vom Browser beschreibbar (die getippte Eingabe bzw. der Editor-Inhalt). Alles andere ist
 * signiert und ändert sich nur über die Aktionen; geprüft wird immer auf dem Server, und gezählt wird immer für
 * den angemeldeten Benutzer – der Browser kann weder Schritt noch Ergebnis noch Benutzer fälschen.
 */
#[AsLiveComponent('ShellcraftPlayer', template: 'tool/shellcraft/components/player.html.twig')]
final class ShellcraftPlayer
{
    use DefaultActionTrait;

    public const string IDLE = 'idle';
    public const string RIGHT = 'right';
    public const string WRONG = 'wrong';
    public const string REVEALED = 'revealed';
    public const string FINISHED = 'finished';

    private const int TERMINAL_LINES = 40;

    #[LiveProp]
    public string $lessonId = '';

    #[LiveProp]
    public string $mode = 'lesson';

    /** Im Popup: ohne Kopfleiste, Rückmeldung unter der Aufgabe, kleiner Abschluss. */
    #[LiveProp]
    public bool $compact = false;

    /** @var list<string> Wiederholung: die Aufgaben-IDs in Reihenfolge */
    #[LiveProp]
    public array $queue = [];

    #[LiveProp]
    public int $index = 0;

    #[LiveProp]
    public string $status = self::IDLE;

    /** Eingabe (command/terminal) bzw. Dateiinhalt (fix). */
    #[LiveProp(writable: true)]
    public string $answer = '';

    /** number: Eingabe war nicht lesbar – Hinweis statt Fehlversuch */
    #[LiveProp]
    public string $notice = '';

    /** @var list<string> Gewählte Antworten (choice/predict/flow), Zeilennummer (spot) bzw. Reihenfolge der Item-Indizes (order) */
    #[LiveProp]
    public array $selected = [];

    /** @var array<int, int> match: linker Index → rechter Index */
    #[LiveProp]
    public array $pairs = [];

    /** match: angetippter linker Eintrag, der noch seinen Partner sucht */
    #[LiveProp]
    public ?int $pending = null;

    #[LiveProp]
    public int $level = 1;

    #[LiveProp]
    public int $tries = 0;

    #[LiveProp]
    public bool $hintShown = false;

    #[LiveProp]
    public int $sessionXp = 0;

    #[LiveProp]
    public int $lastXp = 0;

    #[LiveProp]
    public ?int $lastBox = null;

    #[LiveProp]
    public bool $lastDue = true;

    #[LiveProp]
    public int $combo = 0;

    /** @var array<int, string> Schritt-Index → ok|hint|revealed|seen */
    #[LiveProp]
    public array $results = [];

    /** @var list<array{in: string, out: string, kind: string}> Verlauf im Übungsterminal */
    #[LiveProp]
    public array $terminal = [];

    /** @var list<string> */
    #[LiveProp]
    public array $badgesBefore = [];

    /** @var array<string, mixed> Werte für die Abschlussseite */
    #[LiveProp]
    public array $summary = [];

    /** @var list<Step>|null */
    private ?array $steps = null;

    public function __construct(
        private readonly ContentRepository $content,
        private readonly AnswerChecker $checker,
        private readonly ProgressService $progress,
        private readonly StatsService $stats,
        private readonly BadgeService $badges,
        private readonly Security $security,
        private readonly WordService $words,
    ) {
    }

    /** @param list<string> $queue mode „words“: feste Aufgaben (Popup); leer = WordService wählt fünf */
    public function mount(string $lessonId = '', string $mode = 'lesson', array $queue = [], bool $compact = false): void
    {
        $user = $this->user();
        $this->mode = \in_array($mode, ['review', 'words'], true) ? $mode : 'lesson';
        $this->compact = $compact;
        $this->lessonId = $lessonId;
        $this->level = $this->progress->profile($user)->getExplainLevel();
        $this->badgesBefore = $this->badges->earned($user);

        if ('review' === $this->mode) {
            $this->queue = $this->stats->dueExerciseIds($user, 20);
        } elseif ('words' === $this->mode) {
            $this->queue = [] !== $queue ? array_values(array_filter($queue, 'is_string')) : $this->words->pick($user, 5);
        } else {
            $lesson = $this->lesson();
            $progress = $this->progress->lessonProgress($user, $lesson->id);
            if (null !== $progress && !$progress->isCompleted()) {
                $this->index = min($progress->getCurrentStep(), \count($this->steps()) - 1);
                for ($i = 0; $i < $this->index; ++$i) {
                    $this->results[$i] = 'seen';
                }
            }
        }
        if ([] === $this->steps()) {
            $this->status = self::FINISHED;
            $this->summary = $this->buildSummary($user);
        }
        $this->prepareStep();
    }

    // ------------------------------------------------------------------ Lesen (Template)

    public function getLesson(): ?Lesson
    {
        return 'lesson' === $this->mode ? $this->lesson() : null;
    }

    /** @return list<Step> */
    public function getSteps(): array
    {
        return $this->steps();
    }

    public function getStep(): ?Step
    {
        return $this->steps()[$this->index] ?? null;
    }

    /** Lektion der aktuellen Aufgabe (in der Wiederholung wechselt sie). */
    public function getStepLesson(): ?Lesson
    {
        $step = $this->getStep();

        return null === $step ? null : $this->content->lesson($step->lessonId);
    }

    public function getModuleColor(): string
    {
        $lesson = $this->getStepLesson() ?? $this->getLesson();

        return $this->content->module((string) $lesson?->moduleId)?->color ?? '#3fb950';
    }

    /** terminal oder wissen – im Bereich „Wissen“ stehen Antworttexte nicht in Monospace. */
    public function getModuleArea(): string
    {
        $lesson = $this->getStepLesson() ?? $this->getLesson();

        return $this->content->module((string) $lesson?->moduleId)?->area ?? 'terminal';
    }

    /**
     * Führung (Bereich Natur): Erklären steht im Vordergrund, die Aufgaben am Ende sind Bonus. Nur im Modus
     * „lesson“ – in Wiederholung und Fremdwort-Runde gibt es nur Aufgaben.
     */
    public function getIsTour(): bool
    {
        $lesson = $this->getLesson();

        return null !== $lesson && ($this->content->module($lesson->moduleId)?->isTour() ?? false);
    }

    /** Führung: Schritt-Index, ab dem die Bonusfragen beginnen (null = keine Führung oder keine Aufgaben). */
    public function getBonusStart(): ?int
    {
        return $this->getIsTour() ? $this->getLesson()?->bonusStart() : null;
    }

    /** Die Führung ist gelesen – ab hier darf man abschließen, ohne die Bonusfragen zu beantworten. */
    public function getCanFinish(): bool
    {
        $start = $this->getBonusStart();

        return null !== $start && $this->index >= $start && self::FINISHED !== $this->status;
    }

    /** Bonusfragen: die wievielte von wie vielen (für die Zeile über der Aufgabe). */
    public function getBonusCount(): int
    {
        return \count($this->getLesson()?->exercises() ?? []);
    }

    public function getModuleTitle(): string
    {
        $lesson = $this->getStepLesson() ?? $this->getLesson();

        return $this->content->module((string) $lesson?->moduleId)?->title ?? '';
    }

    /**
     * Antwortmöglichkeiten in einer festen, pro Benutzer gemischten Reihenfolge (damit die richtige nicht immer
     * oben steht).
     *
     * @return list<array{index: int, label: string, chosen: bool, correct: bool}>
     */
    public function getOptions(): array
    {
        $step = $this->getStep();
        if (null === $step || !$step->isChoice()) {
            return [];
        }
        $seed = (string) $this->user()->getId();
        $options = [];
        foreach ($step->options as $i => $label) {
            $options[] = [
                'index' => $i,
                'label' => $label,
                'chosen' => \in_array($label, $this->selected, true),
                'correct' => \in_array($label, $step->answers, true),
                'sort' => crc32($step->id.'|'.$label.'|'.$seed),
            ];
        }
        usort($options, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        return array_map(static function (array $o): array {
            unset($o['sort']);

            return $o;
        }, $options);
    }

    /**
     * order: Die noch nicht eingereihten Schritte in gemischter Reihenfolge.
     *
     * @return list<array{index: int, label: string}>
     */
    public function getOrderPool(): array
    {
        $step = $this->getStep();
        if (null === $step || Step::ORDER !== $step->type) {
            return [];
        }
        $pool = [];
        foreach ($this->shuffled($step, $step->items) as $i) {
            if (!\in_array((string) $i, $this->selected, true)) {
                $pool[] = ['index' => $i, 'label' => $step->items[$i]];
            }
        }

        return $pool;
    }

    /**
     * order: Die eingereihten Schritte; bei falscher Antwort ab der ersten falschen Stelle markiert.
     *
     * @return list<array{index: int, label: string, state: string}>
     */
    public function getOrderPlaced(): array
    {
        $step = $this->getStep();
        if (null === $step || Step::ORDER !== $step->type) {
            return [];
        }
        $out = [];
        $broken = false;
        foreach ($this->selected as $position => $i) {
            $right = (string) $position === $i;
            $broken = $broken || !$right;
            $out[] = ['index' => (int) $i, 'label' => $step->items[(int) $i] ?? '', 'state' => match (true) {
                $this->isDone() => 'right',
                self::WRONG === $this->status => $broken ? 'wrong' : 'right',
                default => '',
            }];
        }

        return $out;
    }

    /**
     * match: linke Spalte in Datei-Reihenfolge, rechte gemischt; je Eintrag sein Partner und Zustand.
     *
     * @return array{left: list<array<string, mixed>>, right: list<array<string, mixed>>}
     */
    public function getMatch(): array
    {
        $step = $this->getStep();
        if (null === $step || Step::MATCH !== $step->type) {
            return ['left' => [], 'right' => []];
        }
        $wrong = self::WRONG === $this->status;
        $number = [];
        $n = 0;
        foreach (array_keys($step->pairs) as $i) {
            if (isset($this->pairs[$i])) {
                $number[$i] = ++$n;
            }
        }
        $left = [];
        foreach ($step->pairs as $i => $pair) {
            $partner = $this->pairs[$i] ?? null;
            $left[] = ['index' => $i, 'label' => $pair[0], 'number' => $number[$i] ?? null, 'pending' => $this->pending === $i,
                'state' => null === $partner ? '' : ($this->isDone() || ($wrong && $partner === $i) ? 'right' : ($wrong ? 'wrong' : 'paired'))];
        }
        $right = [];
        $owner = array_flip($this->pairs);
        foreach ($this->shuffled($step, array_column($step->pairs, 1)) as $j) {
            $from = $owner[$j] ?? null;
            $right[] = ['index' => $j, 'label' => $step->pairs[$j][1], 'number' => null === $from ? null : $number[$from],
                'state' => null === $from ? '' : ($this->isDone() || ($wrong && $from === $j) ? 'right' : ($wrong ? 'wrong' : 'paired'))];
        }

        return ['left' => $left, 'right' => $right];
    }

    /**
     * Indizes von $labels in einer festen, pro Benutzer und Aufgabe gemischten Reihenfolge. Ist die Mischung
     * zufällig schon die richtige Reihenfolge, wird einmal gedreht.
     *
     * @param list<string> $labels
     *
     * @return list<int>
     */
    private function shuffled(Step $step, array $labels): array
    {
        $seed = (string) $this->user()->getId();
        $keys = array_keys($labels);
        usort($keys, static fn (int $a, int $b): int => crc32($step->id.'|'.$labels[$a].'|'.$seed) <=> crc32($step->id.'|'.$labels[$b].'|'.$seed));
        if ($keys === array_keys($labels) && \count($keys) > 1) {
            $keys = [...\array_slice($keys, 1), $keys[0]];
        }

        return $keys;
    }

    /**
     * Tab-Vervollständigung (shellcraft_complete_controller.js): Datei-, Ordner- und Containernamen, die es in der
     * Aufgabe „gibt“ – aus `files:` oder, ohne `files:`, aus dem Aufgabentext und den schon angezeigten Ausgaben.
     * Nie aus Lösung, accept oder goal, sonst verriete Tab die Antwort.
     *
     * @return list<string>
     */
    public function getCompletionWords(): array
    {
        $step = $this->getStep();
        if (null === $step || !\in_array($step->type, [Step::COMMAND, Step::TERMINAL], true)) {
            return [];
        }
        if ([] !== $step->files) {
            return $step->files;
        }
        $words = [];
        preg_match_all('/`([^`]+)`/', $step->text, $code);
        $sources = [...$code[1], ...array_column($this->terminal, 'out')];
        foreach ($sources as $text) {
            foreach (preg_split('/[\s|;&<>()"\'`,]+/', (string) $text) ?: [] as $word) {
                $word = rtrim($word, '.:');
                // Namen mit mindestens zwei Zeichen, keine Schalter, keine reinen Zahlen oder Zeiten
                if (\strlen($word) >= 2 && preg_match('#^[~./\w][\w.@/~-]*$#u', $word) && !str_starts_with($word, '-') && !preg_match('/^[\d.:]+$/', $word)) {
                    $words[$word] = true;
                }
            }
        }

        return array_keys($words);
    }

    public function isDone(): bool
    {
        return \in_array($this->status, [self::RIGHT, self::REVEALED], true);
    }

    /** @return list<string> Farbe je Fortschritts-Segment */
    public function getSegments(): array
    {
        $out = [];
        foreach ($this->steps() as $i => $step) {
            $out[] = match (true) {
                $i === $this->index && self::FINISHED !== $this->status => 'now',
                isset($this->results[$i]) => $this->results[$i],
                default => 'todo',
            };
        }

        return $out;
    }

    public function getHud(): array
    {
        return $this->stats->hud($this->user());
    }

    /** Die nächste Lektion: die folgende im selben Modul, sonst die Empfehlung. */
    public function getNextLesson(): ?Lesson
    {
        $lesson = $this->getLesson();
        if (null !== $lesson) {
            $lessons = $this->content->module($lesson->moduleId)?->lessons ?? [];
            foreach ($lessons as $i => $l) {
                if ($l->id === $lesson->id && isset($lessons[$i + 1])) {
                    return $lessons[$i + 1];
                }
            }
        }
        $recommended = $this->stats->recommended($this->user());

        return $recommended?->id === $lesson?->id ? null : $recommended;
    }

    /** cloze: Text vor und nach der Lücke */
    public function getGap(): array
    {
        $step = $this->getStep();

        return null !== $step && Step::CLOZE === $step->type ? $step->gapParts() : ['', ''];
    }

    public function getDueCount(): int
    {
        return \count($this->stats->dueExerciseIds($this->user()));
    }

    public function getLevelNames(): array
    {
        return Lesson::LEVEL_NAMES;
    }

    public function getLevelHints(): array
    {
        return Lesson::LEVEL_HINTS[$this->getModuleArea()] ?? Lesson::LEVEL_HINTS[Module::TERMINAL];
    }

    // ------------------------------------------------------------------ Aktionen

    #[LiveAction]
    public function chooseLevel(#[LiveArg] int $level): void
    {
        $this->level = max(1, min(4, $level));
        $this->progress->chooseLevel($this->user(), $this->level);
    }

    /** Führung: nach dem letzten Erklärschritt abschließen und die Bonusfragen liegen lassen. */
    #[LiveAction]
    public function finishTour(): void
    {
        if (!$this->getCanFinish()) {
            return;
        }
        $this->finish();
    }

    #[LiveAction]
    public function next(): void
    {
        $step = $this->getStep();
        if (null === $step || self::FINISHED === $this->status || ($step->isExercise() && !$this->isDone())) {
            return;
        }
        $this->results[$this->index] ??= 'ok';
        ++$this->index;
        $this->resetStep();

        if ($this->index >= \count($this->steps())) {
            $this->finish();

            return;
        }
        if ('lesson' === $this->mode) {
            $this->progress->moveTo($this->user(), $this->lesson(), $this->index);
        }
        $this->prepareStep();
    }

    /** Einfachauswahl: Klick auf eine Antwort prüft sofort. Mehrfachauswahl: umschalten, geprüft wird mit check(). */
    #[LiveAction]
    public function pick(#[LiveArg] int $option): void
    {
        $step = $this->getStep();
        if (null !== $step && Step::SPOT === $step->type && !$this->isDone() && isset($step->codeLines()[$option])) {
            $this->selected = [(string) ($option + 1)];
            $this->evaluate($this->selected[0]);

            return;
        }
        if (null === $step || !$step->isChoice() || $this->isDone() || !isset($step->options[$option])) {
            return;
        }
        $label = $step->options[$option];
        if ($step->isMultiple()) {
            $this->selected = \in_array($label, $this->selected, true)
                ? array_values(array_diff($this->selected, [$label]))
                : [...$this->selected, $label];
            if (self::WRONG === $this->status) {
                $this->status = self::IDLE;
            }

            return;
        }
        $this->selected = [$label];
        $this->evaluate($label);
    }

    /** order: Schritt aus dem Vorrat hinten anhängen bzw. aus der Reihe zurücklegen. */
    #[LiveAction]
    public function place(#[LiveArg] int $item): void
    {
        $step = $this->getStep();
        if (null === $step || Step::ORDER !== $step->type || $this->isDone() || !isset($step->items[$item])) {
            return;
        }
        $key = (string) $item;
        $this->selected = \in_array($key, $this->selected, true)
            ? array_values(array_diff($this->selected, [$key]))
            : [...$this->selected, $key];
        if (self::WRONG === $this->status) {
            $this->status = self::IDLE;
        }
    }

    /** match: links antippen merkt den Eintrag vor, rechts antippen verbindet ihn. Erneutes Antippen löst ein Paar. */
    #[LiveAction]
    public function pair(#[LiveArg] string $side, #[LiveArg] int $index): void
    {
        $step = $this->getStep();
        if (null === $step || Step::MATCH !== $step->type || $this->isDone() || !isset($step->pairs[$index])) {
            return;
        }
        if (self::WRONG === $this->status) {
            $this->status = self::IDLE;
        }
        if ('left' === $side) {
            unset($this->pairs[$index]);
            $this->pending = $this->pending === $index ? null : $index;

            return;
        }
        $owner = array_search($index, $this->pairs, true);
        if (false !== $owner) {
            unset($this->pairs[$owner]);
        }
        $left = $this->pending ?? $this->firstUnpaired($step);
        if (null === $left || $owner === $left) {
            $this->pending = null;

            return;
        }
        $this->pairs[$left] = $index;
        ksort($this->pairs);
        $this->pending = null;
    }

    private function firstUnpaired(Step $step): ?int
    {
        foreach (array_keys($step->pairs) as $i) {
            if (!isset($this->pairs[$i])) {
                return $i;
            }
        }

        return null;
    }

    #[LiveAction]
    public function check(): void
    {
        $step = $this->getStep();
        if (null === $step) {
            return;
        }
        if (!$step->isExercise() || $this->isDone()) {
            $this->next();

            return;
        }
        match (true) {
            Step::TERMINAL === $step->type => $this->run($step),
            $step->isChoice() => [] === $this->selected ? null : $this->evaluate(implode("\n", $this->selected)),
            Step::ORDER === $step->type => \count($this->selected) < \count($step->items) ? null : $this->evaluate($this->answerText($step)),
            Step::MATCH === $step->type => \count($this->pairs) < \count($step->pairs) ? null : $this->evaluate($this->answerText($step)),
            Step::SPOT === $step->type => null,
            Step::NUMBER === $step->type => $this->checkNumber(),
            default => '' === trim($this->answer) ? null : $this->evaluate($this->answer),
        };
    }

    /** number: Unlesbares (Tippfehler, „2, 3“ statt „2; 3“) zählt nicht als Fehlversuch. */
    private function checkNumber(): void
    {
        $this->notice = '';
        if ('' === trim($this->answer)) {
            return;
        }
        $error = null;
        if (null === NumberAnswer::read($this->answer, $error)) {
            $this->notice = 'Das kann ich nicht lesen: '.$error;
            if (self::WRONG === $this->status) {
                $this->status = self::IDLE;
            }

            return;
        }
        $this->evaluate($this->answer);
    }

    #[LiveAction]
    public function hint(): void
    {
        if (null !== $this->getStep()?->hint && !$this->isDone()) {
            $this->hintShown = true;
        }
    }

    #[LiveAction]
    public function retry(): void
    {
        if (self::WRONG !== $this->status) {
            return;
        }
        $this->status = self::IDLE;
        $step = $this->getStep();
        if ($step?->isChoice() && !$step->isMultiple() || Step::SPOT === $step?->type) {
            $this->selected = [];
        }
        if (Step::ORDER === $step?->type) {
            // den richtigen Anfang behalten
            $keep = [];
            foreach ($this->selected as $position => $i) {
                if ((string) $position !== $i) {
                    break;
                }
                $keep[] = $i;
            }
            $this->selected = $keep;
        }
        if (Step::MATCH === $step?->type) {
            $this->pairs = array_filter($this->pairs, static fn (int $right, int $left): bool => $right === $left, \ARRAY_FILTER_USE_BOTH);
        }
    }

    #[LiveAction]
    public function reveal(): void
    {
        $step = $this->getStep();
        if (null === $step || !$step->isExercise() || $this->isDone()) {
            return;
        }
        $this->progress->recordAnswer($this->user(), $step, $this->answerText($step), false, $this->hintShown, $this->tries, revealed: true);
        $this->status = self::REVEALED;
        $this->results[$this->index] = 'revealed';
        $this->combo = 0;
        $this->lastXp = 0;
        $this->lastBox = 1;
        match (true) {
            $step->isChoice(), Step::SPOT === $step->type => $this->selected = $step->answers,
            Step::ORDER === $step->type => $this->selected = array_map('strval', array_keys($step->items)),
            Step::MATCH === $step->type => $this->pairs = array_combine(array_keys($step->pairs), array_keys($step->pairs)),
            Step::TERMINAL === $step->type => $this->addLine((string) $step->solution, (string) $step->goalOutput, 'solution'),
            Step::NUMBER === $step->type => $this->answer = implode('; ', $step->answers),
            default => $this->answer = (string) $step->solution,
        };
    }

    // ------------------------------------------------------------------ intern

    private function run(Step $step): void
    {
        $command = trim($this->answer);
        $this->answer = '';
        if ('' === $command) {
            return;
        }
        $normalized = AnswerChecker::normalizeSpace($command);
        if ('clear' === $normalized) {
            $this->terminal = [];

            return;
        }
        if ('help' === $normalized) {
            $this->addLine($command, "Dieses Übungsterminal kennt nur die Befehle dieser Aufgabe.\nPfeiltasten: frühere Eingaben · clear: Bildschirm leeren", 'info');

            return;
        }
        if ($this->checker->check($step, $command)) {
            $this->addLine($command, (string) $step->goalOutput, 'goal');
            $this->evaluate($command);

            return;
        }
        if (\array_key_exists($normalized, $step->scenario)) {
            $this->addLine($command, $step->scenario[$normalized], 'out');
            if (self::WRONG === $this->status) {
                $this->status = self::IDLE;
            }

            return;
        }
        $name = strtok($normalized, ' ') ?: $normalized;
        if (self::commandHead($command) !== self::commandHead((string) $step->solution)) {
            // Kein erkennbarer Lösungsversuch (anderer Befehl, Tippfehler, Ausprobieren): kein Fehlversuch
            $this->addLine($command, \sprintf('%s: Das gibt es in diesem Übungsterminal nicht – es kennt nur die Befehle dieser Aufgabe. help zeigt, was geht.', $name), 'info');
            if (self::WRONG === $this->status) {
                $this->status = self::IDLE;
            }

            return;
        }
        $this->addLine($command, \sprintf('%s: Das führt hier nicht zum Ziel. Tipp: Lies die Aufgabe noch einmal oder hol dir einen Hinweis.', $name), 'error');
        $this->evaluate($command, forceWrong: true);
    }

    /** Werkzeuge, bei denen erst der Unterbefehl sagt, was gemeint ist (git log ≠ git push). */
    private const array SUBCOMMAND_TOOLS = ['git', 'docker', 'systemctl', 'wg', 'ip', 'apt', 'npm', 'composer', 'make'];

    /**
     * Kopf eines Befehls für „ist das ein Lösungsversuch?“: Befehlsname (ohne sudo), bei Werkzeugen mit
     * Unterbefehlen auch der Unterbefehl (docker compose: auch dessen Unterbefehl).
     */
    private static function commandHead(string $command): string
    {
        $words = [];
        foreach (ShellTokenizer::tokenize($command) as $token) {
            if ($token['op']) {
                break;
            }
            $words[] = $token['value'];
        }
        if ('sudo' === ($words[0] ?? null)) {
            array_shift($words);
        }
        $head = [array_shift($words) ?? ''];
        $words = array_values(array_filter($words, static fn (string $w): bool => !str_starts_with($w, '-')));
        if (\in_array($head[0], self::SUBCOMMAND_TOOLS, true) && isset($words[0])) {
            $head[] = array_shift($words);
            if ('docker compose' === implode(' ', $head) && isset($words[0])) {
                $head[] = $words[0];
            }
        }

        return implode(' ', $head);
    }

    private function evaluate(string $input, bool $forceWrong = false): void
    {
        $step = $this->getStep();
        if (null === $step) {
            return;
        }
        $correct = !$forceWrong && $this->checker->check($step, match (true) {
            $step->isChoice(), Step::SPOT === $step->type, Step::ORDER === $step->type => $this->selected,
            Step::MATCH === $step->type => $this->pairs,
            default => $input,
        });
        $outcome = $this->progress->recordAnswer($this->user(), $step, $input, $correct, $this->hintShown, $this->tries);

        if ($correct) {
            $this->status = self::RIGHT;
            $this->lastXp = $outcome['xp'];
            $this->lastBox = $outcome['box'];
            $this->lastDue = $outcome['due'];
            $this->sessionXp += $outcome['xp'];
            ++$this->combo;
            $this->results[$this->index] = 0 === $this->tries && !$this->hintShown ? 'ok' : 'hint';

            return;
        }
        $this->status = self::WRONG;
        ++$this->tries;
        $this->combo = 0;
    }

    private function finish(): void
    {
        $user = $this->user();
        $this->status = self::FINISHED;
        $this->index = max(0, \count($this->steps()) - 1);
        $this->summary = $this->buildSummary($user);
    }

    /** @return array<string, mixed> */
    private function buildSummary(User $user): array
    {
        $exercises = 0;
        $firstTry = 0;
        $answered = 0;
        foreach ($this->steps() as $i => $step) {
            if ($step->isExercise()) {
                ++$exercises;
                $firstTry += 'ok' === ($this->results[$i] ?? null) ? 1 : 0;
                $answered += \in_array($this->results[$i] ?? null, ['ok', 'hint', 'revealed'], true) ? 1 : 0;
            }
        }
        $resumed = \in_array('seen', $this->results, true);
        $perfect = $exercises > 0 && $firstTry === $exercises && !$resumed;
        if ('lesson' === $this->mode && [] !== $this->steps()) {
            $this->progress->completeLesson($user, $this->lesson(), $firstTry, $perfect);
        }
        $profile = $this->progress->profile($user);
        $after = Leveling::forXp($profile->getXp());
        $before = Leveling::forXp($profile->getXp() - $this->sessionXp);

        return [
            'xp' => $this->sessionXp,
            'firstTry' => $firstTry,
            'exercises' => $exercises,
            'tour' => $this->getIsTour(),
            'answered' => $answered,
            'perfect' => $perfect,
            'streak' => $this->progress->currentStreak($profile),
            'levelUp' => $after['level'] > $before['level'],
            'levelPercentBefore' => $after['level'] > $before['level'] ? 0 : $before['percent'],
            'level' => $after,
            'newBadges' => array_values(array_diff($this->badges->earned($user), $this->badgesBefore)),
        ];
    }

    private function resetStep(): void
    {
        $this->status = self::IDLE;
        $this->answer = '';
        $this->selected = [];
        $this->pairs = [];
        $this->pending = null;
        $this->notice = '';
        $this->tries = 0;
        $this->hintShown = false;
        $this->terminal = [];
        $this->lastXp = 0;
        $this->lastBox = null;
        $this->lastDue = true;
    }

    /** Fix-Aufgaben beginnen mit der kaputten Datei im Editor. */
    private function prepareStep(): void
    {
        $step = $this->getStep();
        if (null !== $step && Step::FIX === $step->type && '' === $this->answer && self::IDLE === $this->status) {
            $this->answer = $step->broken;
        }
    }

    private function addLine(string $in, string $out, string $kind): void
    {
        $this->terminal[] = ['in' => $in, 'out' => $out, 'kind' => $kind];
        $this->terminal = \array_slice($this->terminal, -self::TERMINAL_LINES);
    }

    private function answerText(Step $step): string
    {
        return match (true) {
            $step->isChoice() => implode("\n", $this->selected),
            Step::SPOT === $step->type => 'Zeile '.implode(', ', $this->selected),
            Step::ORDER === $step->type => implode("\n", array_map(static fn (string $i): string => $step->items[(int) $i] ?? '?', $this->selected)),
            Step::MATCH === $step->type => implode("\n", array_map(static fn (int $l, int $r): string => $step->pairs[$l][0].' → '.($step->pairs[$r][1] ?? '?'), array_keys($this->pairs), $this->pairs)),
            default => $this->answer,
        };
    }

    /** @return list<Step> */
    private function steps(): array
    {
        if (null !== $this->steps) {
            return $this->steps;
        }
        if ('lesson' !== $this->mode) {
            return $this->steps = array_values(array_filter(array_map(fn (string $id): ?Step => $this->content->exercise($id), $this->queue)));
        }

        return $this->steps = $this->lesson()->playSteps();
    }

    private function lesson(): Lesson
    {
        return $this->content->lesson($this->lessonId) ?? throw new NotFoundHttpException();
    }

    private function user(): User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : throw new AccessDeniedException();
    }
}

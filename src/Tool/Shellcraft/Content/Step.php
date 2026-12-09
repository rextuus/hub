<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

/**
 * Ein Schritt einer Lektion: eine Erklärung oder eine Aufgabe. Aufgaben haben eine stabile ID
 * (`<lesson-id>.<name>`), an der Fortschritt und Wiederholung hängen.
 */
final readonly class Step
{
    public const string LEVELS = 'levels';
    public const string EXPLAIN = 'explain';
    public const string CHOICE = 'choice';
    public const string PREDICT = 'predict';
    public const string COMMAND = 'command';
    public const string TERMINAL = 'terminal';
    public const string FIX = 'fix';
    // Bereich „Wissen“
    public const string FLOW = 'flow';
    public const string ORDER = 'order';
    public const string MATCH = 'match';
    public const string SPOT = 'spot';
    // Bereich „Mathe“
    public const string NUMBER = 'number';
    // Bereich „Sprache“
    public const string CLOZE = 'cloze';

    /** Animationen für `anim:` (templates/tool/shellcraft/anims/_<name>.html.twig). */
    public const array ANIMS = [
        // Natur
        'forces', 'standard-model', 'light-clock', 'proton-hop', 'ph-scale', 'battery', 'double-slit', 'entropy', 'transistor', 'crispr', 'mrna',
        // Natur: Physik, Bilder zu den Erklärschritten
        'force-scales', 'atom-touch', 'nucleus-balance', 'beta-decay', 'unify-tree',
        'matter-zoom', 'quark-charge', 'generations', 'higgs-field', 'annihilation', 'confinement',
        'train-light', 'gamma-curve', 'spacetime-well', 'gps-clock', 'emc2', 'grav-waves', 'twin-paths',
        'energy-steps', 'photo-effect', 'uncertainty', 'tunneling', 'entangle',
        'heat-mix', 'laws-three', 'kelvin-scale', 'heat-cycle', 'carnot-bar',
        'band-gap', 'doping', 'pn-junction', 'led-solar', 'nand-gate', 'chip-steps',
        'force-range', 'sun-forces', 'what-if', 'detector', 'dark-budget', 'simultaneity', 'equivalence', 'horizon', 'spectrum', 'interpretations', 'qubits', 'boltzmann', 'heat-ways', 'time-arrow', 'why-silicon', 'memory-cells', 'grid-path', 'shock-ladder', 'domains', 'earth-field', 'induction-uses',
        'bronsted', 'ph-log', 'strong-weak', 'buffer', 'kitchen-acids',
        'redox', 'cell-parts', 'energy-density', 'battery-aging', 'beyond-lithium',
        // Natur: Strom, Magnetismus, Induktion
        'current-flow', 'water-circuit', 'ohm-triangle', 'power-bars', 'series-parallel', 'ac-grid', 'rcd',
        'mag-field', 'oersted', 'motor', 'induction', 'transformer', 'em-wave',
        // Terminal
        'path-tree', 'ls-long', 'inode', 'pipe', 'streams', 'grep-scan', 'find-walk', 'sort-uniq', 'fs-tree',
        'git-areas', 'git-graph', 'git-reset', 'docker-layers', 'docker-volume', 'docker-net',
        'compose-stack', 'ports-map', 'health', 'make-dag', 'systemd-states', 'systemd-verbs',
        'osi-ladder', 'net-errors', 'request-path', 'ssh-keys', 'ssh-tunnel', 'wg-tunnel', 'wg-allowed',
        // Wissen
        'session', 'oauth-code', 'jwt',
        // Mathe
        'power-ladder', 'log-scale', 'binom-square', 'secant-tangent', 'riemann', 'vector-add',
        'dot-product', 'prob-tree', 'base-rate',
    ];

    /** Lücke in einem cloze-Text. */
    public const string GAP = '___';

    /** Typen, die immer geprüft werden; flow nur mit Frage (askAt). */
    public const array EXERCISE_TYPES = [self::CHOICE, self::PREDICT, self::COMMAND, self::TERMINAL, self::FIX, self::ORDER, self::MATCH, self::SPOT, self::NUMBER, self::CLOZE];

    /**
     * @param list<string>                     $options  choice/predict: Antwortmöglichkeiten
     * @param list<string>                     $answers  choice/predict: richtige Antwort(en)
     * @param list<array<string, mixed>>       $accept   command/fix: Alternativen, je eine Liste von Bedingungen
     * @param array<string, string>            $scenario terminal: Eingabe → Ausgabe
     * @param list<array<string, mixed>>       $goal     terminal: wie $accept, für den lösenden Befehl
     * @param list<string>                     $items    order: Schritte in richtiger Reihenfolge
     * @param list<array{0: string, 1: string}> $pairs   match: [links, rechts] in richtiger Zuordnung
     * @param list<string>                     $actors   flow: Akteure (Spalten)
     * @param list<array{from: int, to: int, label: string, note: ?string}> $messages flow: Nachrichten (Index in $actors)
     * @param array<string, mixed>|null        $graph    Funktionsgraph (Math\Graph::normalize), für explain/choice/number
     * @param list<string>                     $files    command/terminal: Datei- und Ordnernamen für die Tab-Vervollständigung
     */
    public function __construct(
        public string $type,
        public string $lessonId,
        public ?string $id = null,
        public string $text = '',
        public ?string $title = null,
        public ?string $code = null,
        public array $options = [],
        public array $answers = [],
        public array $accept = [],
        public ?string $hint = null,
        public ?string $solution = null,
        public ?string $explain = null,
        public string $prompt = 'wolfgang@abyss:~$',
        public array $scenario = [],
        public array $goal = [],
        public ?string $goalOutput = null,
        public string $language = 'text',
        public string $broken = '',
        public array $items = [],
        public array $pairs = [],
        public array $actors = [],
        public array $messages = [],
        public ?int $askAt = null,
        public ?string $file = null,
        public ?string $question = null,
        public ?float $tolerance = null,
        public ?string $unit = null,
        public ?array $graph = null,
        public array $files = [],
        public ?string $anim = null,
    ) {
    }

    public function isExercise(): bool
    {
        return \in_array($this->type, self::EXERCISE_TYPES, true) || $this->isFlowQuestion();
    }

    /** Auswahl aus Optionen: choice, predict, cloze (Lücke) und flow mit Frage „Was kommt als Nächstes?“. */
    public function isChoice(): bool
    {
        return \in_array($this->type, [self::CHOICE, self::PREDICT, self::CLOZE], true) || $this->isFlowQuestion();
    }

    public function isFlowQuestion(): bool
    {
        return self::FLOW === $this->type && null !== $this->askAt;
    }

    /** spot: die Zeilen des Codes (1-basiert gezählt in $answers). */
    public function codeLines(): array
    {
        return explode("\n", rtrim((string) $this->code, "\n"));
    }

    /**
     * cloze: der Text vor und nach der Lücke.
     *
     * @return array{0: string, 1: string}
     */
    public function gapParts(): array
    {
        $parts = explode(self::GAP, $this->text, 2);

        return [$parts[0], $parts[1] ?? ''];
    }

    public function isMultiple(): bool
    {
        return $this->isChoice() && \count($this->answers) > 1;
    }

    /** Der Teil der ID nach der Lektion, z. B. „flag-i“. */
    public function shortId(): string
    {
        return substr((string) $this->id, \strlen($this->lessonId) + 1);
    }

    public function moduleId(): string
    {
        return strstr($this->lessonId, '.', true) ?: $this->lessonId;
    }
}

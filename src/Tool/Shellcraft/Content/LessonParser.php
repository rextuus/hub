<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

use App\Tool\Shellcraft\Checker\AnswerChecker;
use App\Tool\Shellcraft\Math\Expression;
use App\Tool\Shellcraft\Math\Graph;

/**
 * Wandelt eine Lektionsdatei (YAML-Array) in eine Lesson um. Streng: unbekannte Schlüssel, fehlende Pflichtfelder
 * und falsche Typen sind Fehler (ContentException mit Datei und Stelle), damit Tippfehler nicht still verschwinden.
 */
final class LessonParser
{
    public const string ID_PATTERN = '/^[a-z0-9][a-z0-9-]*$/';

    private const array STEP_KEYS = [
        Step::EXPLAIN => ['type', 'title', 'body', 'code', 'graph', 'anim'],
        Step::CHOICE => ['type', 'id', 'question', 'code', 'graph', 'anim', 'options', 'answer', 'hint', 'explain'],
        Step::PREDICT => ['type', 'id', 'question', 'code', 'options', 'answer', 'hint', 'explain'],
        Step::COMMAND => ['type', 'id', 'task', 'accept', 'hint', 'solution', 'explain', 'prompt', 'files'],
        Step::TERMINAL => ['type', 'id', 'task', 'scenario', 'goal', 'goal_output', 'hint', 'solution', 'explain', 'prompt', 'files'],
        Step::FIX => ['type', 'id', 'task', 'language', 'file', 'broken', 'accept', 'hint', 'solution', 'explain'],
        Step::FLOW => ['type', 'id', 'title', 'body', 'actors', 'messages', 'ask', 'hint', 'explain'],
        Step::ORDER => ['type', 'id', 'question', 'items', 'hint', 'explain'],
        Step::MATCH => ['type', 'id', 'question', 'pairs', 'hint', 'explain'],
        Step::SPOT => ['type', 'id', 'question', 'language', 'file', 'code', 'answer', 'hint', 'explain'],
        Step::NUMBER => ['type', 'id', 'question', 'graph', 'answer', 'tolerance', 'unit', 'solution', 'hint', 'explain'],
        Step::CLOZE => ['type', 'id', 'text', 'answer', 'hint', 'explain'],
        Step::WRITE => ['type', 'id', 'task', 'use', 'min_words', 'solution', 'hint', 'explain'],
    ];

    public const array LANGUAGES = ['yaml', 'make', 'ini', 'dockerfile', 'sh', 'text', 'http', 'json'];

    /** @param array<mixed> $data */
    public function parse(array $data, string $file, string $moduleId, string $slug): Lesson
    {
        $where = basename(\dirname($file)).'/'.basename($file);
        $this->onlyKeys($data, ['id', 'title', 'summary', 'levels', 'steps'], $where);

        $id = $this->string($data, 'id', $where);
        if ($id !== $moduleId.'.'.$slug) {
            throw new ContentException(\sprintf('%s: id muss „%s.%s“ heißen (Modul-Ordner + Dateiname ohne Nummer), ist „%s“.', $where, $moduleId, $slug, $id));
        }

        $levels = $data['levels'] ?? null;
        if (!\is_array($levels) || !array_is_list($levels) || 4 !== \count($levels)) {
            throw new ContentException(\sprintf('%s: levels muss genau 4 Einträge haben (%s).', $where, implode(', ', Lesson::LEVEL_NAMES)));
        }
        $levelTexts = [];
        foreach ($levels as $i => $level) {
            if (\is_array($level)) {
                $this->onlyKeys($level, ['body'], $where.' levels['.$i.']');
                $level = $level['body'] ?? null;
            }
            if (!\is_string($level) || '' === trim($level)) {
                throw new ContentException(\sprintf('%s: levels[%d] ist leer.', $where, $i));
            }
            $levelTexts[$i + 1] = $level;
        }

        $steps = $data['steps'] ?? null;
        if (!\is_array($steps) || !array_is_list($steps) || [] === $steps) {
            throw new ContentException($where.': steps fehlt oder ist leer.');
        }
        $parsed = [];
        $ids = [];
        foreach ($steps as $i => $step) {
            $at = \sprintf('%s steps[%d]', $where, $i);
            if (!\is_array($step)) {
                throw new ContentException($at.': kein Eintrag mit Schlüsseln.');
            }
            $parsed[] = $s = $this->step($step, $id, $at);
            if (null !== $s->id) {
                if (isset($ids[$s->id])) {
                    throw new ContentException(\sprintf('%s: doppelte id „%s“.', $at, $s->shortId()));
                }
                $ids[$s->id] = true;
            }
        }

        return new Lesson(
            id: $id,
            moduleId: $moduleId,
            slug: $slug,
            title: $this->string($data, 'title', $where),
            summary: $this->string($data, 'summary', $where, required: false) ?? '',
            levels: $levelTexts,
            steps: $parsed,
            file: $file,
        );
    }

    /** @param array<mixed> $s */
    private function step(array $s, string $lessonId, string $at): Step
    {
        $type = $s['type'] ?? null;
        if (!\is_string($type) || !isset(self::STEP_KEYS[$type])) {
            throw new ContentException(\sprintf('%s: type muss eins von %s sein.', $at, implode(', ', array_keys(self::STEP_KEYS))));
        }
        $this->onlyKeys($s, self::STEP_KEYS[$type], $at);

        if (Step::FLOW === $type && !isset($s['ask'])) {
            if (isset($s['id']) || isset($s['hint']) || isset($s['explain'])) {
                throw new ContentException($at.': flow ohne ask ist eine Erklärung – id, hint und explain nur zusammen mit ask.');
            }

            return $this->flow($s, $lessonId, null, $at, ['hint' => null, 'explain' => null]);
        }
        if (Step::EXPLAIN === $type) {
            return new Step($type, $lessonId,
                text: $this->string($s, 'body', $at),
                title: $this->string($s, 'title', $at, required: false),
                code: $this->string($s, 'code', $at, required: false),
                graph: isset($s['graph']) ? Graph::normalize($s['graph'], $at) : null,
                anim: $this->anim($s, $at),
            );
        }

        $short = $this->string($s, 'id', $at);
        if (!preg_match(self::ID_PATTERN, $short)) {
            throw new ContentException(\sprintf('%s: id „%s“ darf nur a–z, 0–9 und - enthalten.', $at, $short));
        }
        $id = $lessonId.'.'.$short;
        $at .= ' ('.$short.')';
        $common = [
            'hint' => $this->string($s, 'hint', $at, required: false),
            'explain' => $this->string($s, 'explain', $at, required: false),
        ];

        return match ($type) {
            Step::CHOICE, Step::PREDICT => $this->choice($s, $type, $lessonId, $id, $at, $common),
            Step::COMMAND => new Step($type, $lessonId, $id,
                text: $this->string($s, 'task', $at),
                accept: $this->rules($s['accept'] ?? null, $at.' accept'),
                solution: $this->string($s, 'solution', $at),
                prompt: $this->string($s, 'prompt', $at, required: false) ?? 'wolfgang@abyss:~$',
                files: isset($s['files']) ? $this->texts($s['files'], 1, 40, $at.' files') : [],
                hint: $common['hint'], explain: $common['explain'],
            ),
            Step::TERMINAL => new Step($type, $lessonId, $id,
                text: $this->string($s, 'task', $at),
                scenario: $this->scenario($s['scenario'] ?? null, $at),
                goal: $this->rules($s['goal'] ?? null, $at.' goal'),
                goalOutput: $this->string($s, 'goal_output', $at, required: false),
                solution: $this->string($s, 'solution', $at),
                prompt: $this->string($s, 'prompt', $at, required: false) ?? 'wolfgang@abyss:~$',
                files: isset($s['files']) ? $this->texts($s['files'], 1, 40, $at.' files') : [],
                hint: $common['hint'], explain: $common['explain'],
            ),
            Step::FIX => new Step($type, $lessonId, $id,
                text: $this->string($s, 'task', $at),
                language: $this->string($s, 'language', $at, required: false) ?? 'text',
                file: $this->string($s, 'file', $at, required: false),
                broken: $this->string($s, 'broken', $at),
                accept: $this->rules($s['accept'] ?? null, $at.' accept'),
                solution: $this->string($s, 'solution', $at),
                hint: $common['hint'], explain: $common['explain'],
            ),
            Step::FLOW => $this->flow($s, $lessonId, $id, $at, $common),
            Step::ORDER => new Step($type, $lessonId, $id,
                text: $this->string($s, 'question', $at, required: false) ?? 'Bring die Schritte in die richtige Reihenfolge.',
                items: $this->texts($s['items'] ?? null, 3, 8, $at.' items'),
                hint: $common['hint'], explain: $common['explain'],
            ),
            Step::MATCH => $this->match($s, $lessonId, $id, $at, $common),
            Step::SPOT => $this->spot($s, $lessonId, $id, $at, $common),
            Step::NUMBER => $this->number($s, $lessonId, $id, $at, $common),
            Step::CLOZE => $this->cloze($s, $lessonId, $id, $at, $common),
            Step::WRITE => $this->write($s, $lessonId, $id, $at, $common),
        };
    }

    /**
     * flow: Akteure als Spalten, Nachrichten als Pfeile. Mit ask hält der Ablauf vor Nachricht ask.at an und fragt,
     * was als Nächstes kommt (Auswahl wie choice).
     *
     * @param array<mixed>               $s
     * @param array<string, string|null> $common
     */
    private function flow(array $s, string $lessonId, ?string $id, string $at, array $common): Step
    {
        $actors = $this->texts($s['actors'] ?? null, 2, 5, $at.' actors');
        $messages = $s['messages'] ?? null;
        if (!\is_array($messages) || !array_is_list($messages) || [] === $messages) {
            throw new ContentException($at.': messages braucht mindestens eine Nachricht.');
        }
        $parsed = [];
        foreach ($messages as $i => $m) {
            $where = \sprintf('%s messages[%d]', $at, $i);
            if (\is_array($m) && array_is_list($m)) {
                if (3 !== \count($m)) {
                    throw new ContentException($where.': Kurzform ist [von, an, Text].');
                }
                $m = ['from' => $m[0], 'to' => $m[1], 'label' => $m[2]];
            }
            if (!\is_array($m)) {
                throw new ContentException($where.': erwartet [von, an, Text] oder {from, to, label, note}.');
            }
            $this->onlyKeys($m, ['from', 'to', 'label', 'note'], $where);
            $from = array_search($this->string($m, 'from', $where), $actors, true);
            $to = array_search($this->string($m, 'to', $where), $actors, true);
            if (false === $from || false === $to) {
                throw new ContentException(\sprintf('%s: from und to müssen in actors stehen (%s).', $where, implode(', ', $actors)));
            }
            if ($from === $to) {
                throw new ContentException($where.': from und to müssen verschieden sein.');
            }
            $parsed[] = ['from' => $from, 'to' => $to, 'label' => $this->string($m, 'label', $where), 'note' => $this->string($m, 'note', $where, required: false)];
        }

        $askAt = null;
        $choice = ['options' => [], 'answers' => [], 'text' => ''];
        if (isset($s['ask'])) {
            $ask = $s['ask'];
            if (!\is_array($ask)) {
                throw new ContentException($at.': ask braucht at, question, options und answer.');
            }
            $this->onlyKeys($ask, ['at', 'question', 'options', 'answer'], $at.' ask');
            $n = $ask['at'] ?? null;
            if (!\is_int($n) || $n < 1 || $n > \count($parsed)) {
                throw new ContentException(\sprintf('%s ask: at ist die Nummer der gesuchten Nachricht (1–%d).', $at, \count($parsed)));
            }
            $askAt = $n - 1;
            $choice = $this->options($ask, $at.' ask');
            $choice['text'] = $this->string($ask, 'question', $at.' ask', required: false) ?? 'Was passiert als Nächstes?';
        }

        return new Step(Step::FLOW, $lessonId, $id,
            text: $this->string($s, 'body', $at, required: false) ?? '',
            title: $this->string($s, 'title', $at, required: false),
            options: $choice['options'],
            answers: $choice['answers'],
            hint: $common['hint'],
            explain: $common['explain'],
            actors: $actors,
            messages: $parsed,
            askAt: $askAt,
            question: '' === $choice['text'] ? null : $choice['text'],
        );
    }

    /**
     * @param array<mixed>               $s
     * @param array<string, string|null> $common
     */
    private function match(array $s, string $lessonId, string $id, string $at, array $common): Step
    {
        $pairs = $s['pairs'] ?? null;
        if (!\is_array($pairs) || !array_is_list($pairs) || \count($pairs) < 2 || \count($pairs) > 6) {
            throw new ContentException($at.': pairs braucht 2 bis 6 Paare [links, rechts].');
        }
        $out = [];
        foreach ($pairs as $i => $pair) {
            if (!\is_array($pair) || !array_is_list($pair) || 2 !== \count($pair) || !\is_scalar($pair[0]) || !\is_scalar($pair[1]) || '' === trim((string) $pair[0]) || '' === trim((string) $pair[1])) {
                throw new ContentException(\sprintf('%s pairs[%d]: erwartet [links, rechts] mit Text.', $at, $i));
            }
            $out[] = [(string) $pair[0], (string) $pair[1]];
        }
        foreach ([0, 1] as $side) {
            $values = array_column($out, $side);
            if (\count(array_unique($values)) !== \count($values)) {
                throw new ContentException(\sprintf('%s: pairs enthält links oder rechts doppelte Einträge.', $at));
            }
        }

        return new Step(Step::MATCH, $lessonId, $id,
            text: $this->string($s, 'question', $at, required: false) ?? 'Was gehört zusammen?',
            pairs: $out,
            hint: $common['hint'], explain: $common['explain'],
        );
    }

    /**
     * @param array<mixed>               $s
     * @param array<string, string|null> $common
     */
    private function spot(array $s, string $lessonId, string $id, string $at, array $common): Step
    {
        $code = rtrim((string) $this->string($s, 'code', $at), "\n");
        $lines = \count(explode("\n", $code));
        $answers = $s['answer'] ?? null;
        $answers = \is_array($answers) ? array_values($answers) : [$answers];
        foreach ($answers as $answer) {
            if (!\is_int($answer) || $answer < 1 || $answer > $lines) {
                throw new ContentException(\sprintf('%s: answer ist die Nummer der gesuchten Zeile (1–%d).', $at, $lines));
            }
        }
        if (\count($answers) > 1) {
            throw new ContentException($at.': spot sucht genau eine Zeile.');
        }
        $language = $this->string($s, 'language', $at, required: false) ?? 'text';
        if (!\in_array($language, self::LANGUAGES, true)) {
            throw new ContentException(\sprintf('%s: language muss eins von %s sein.', $at, implode(', ', self::LANGUAGES)));
        }

        return new Step(Step::SPOT, $lessonId, $id,
            text: $this->string($s, 'question', $at, required: false) ?? 'Welche Zeile ist das Problem?',
            code: $code,
            answers: array_map('strval', $answers),
            language: $language,
            file: $this->string($s, 'file', $at, required: false),
            hint: $common['hint'], explain: $common['explain'],
        );
    }

    /**
     * number: Zahl(en) oder Term eingeben (Math\NumberAnswer). answer ist eine Zahl, ein Ausdruck („3/4“, „sqrt(2)“,
     * „3x^2 - 2“) oder eine Liste von Zahlen für mehrere Lösungen.
     *
     * @param array<mixed>               $s
     * @param array<string, string|null> $common
     */
    private function number(array $s, string $lessonId, string $id, string $at, array $common): Step
    {
        $answers = $s['answer'] ?? null;
        $answers = \is_array($answers) ? array_values($answers) : [$answers];
        if ([] === $answers || \count($answers) > 6) {
            throw new ContentException($at.': answer braucht eine bis sechs Lösungen.');
        }
        $terms = 0;
        foreach ($answers as $i => $answer) {
            if (!\is_scalar($answer) || '' === trim((string) $answer)) {
                throw new ContentException(\sprintf('%s: answer[%d] fehlt.', $at, $i));
            }
            try {
                $expr = Expression::parse((string) $answer);
            } catch (\InvalidArgumentException $e) {
                throw new ContentException(\sprintf('%s: answer „%s“ ist kein Ausdruck – %s', $at, $answer, $e->getMessage()));
            }
            $terms += $expr->usesX() ? 1 : 0;
            if (!$expr->usesX() && is_nan($expr->evaluate())) {
                throw new ContentException(\sprintf('%s: answer „%s“ ergibt keine Zahl.', $at, $answer));
            }
        }
        if ($terms > 0 && \count($answers) > 1) {
            throw new ContentException($at.': ein Term (mit x) muss die einzige Lösung sein.');
        }
        $tolerance = $s['tolerance'] ?? null;
        if (null !== $tolerance && (!is_numeric($tolerance) || $tolerance <= 0)) {
            throw new ContentException($at.': tolerance ist eine positive Zahl (z. B. 0.005 für zwei Nachkommastellen).');
        }
        $answers = array_map(static fn (mixed $a): string => (string) $a, $answers);

        return new Step(Step::NUMBER, $lessonId, $id,
            text: $this->string($s, 'question', $at),
            answers: $answers,
            solution: $this->string($s, 'solution', $at, required: false) ?? implode('; ', $answers),
            tolerance: null === $tolerance ? null : (float) $tolerance,
            unit: $this->string($s, 'unit', $at, required: false),
            graph: isset($s['graph']) ? Graph::normalize($s['graph'], $at) : null,
            hint: $common['hint'], explain: $common['explain'],
        );
    }

    /**
     * cloze: ein Satz mit genau einer Lücke (___); answer sind die akzeptierten Formen, die erste ist die Lösung.
     *
     * @param array<mixed>               $s
     * @param array<string, string|null> $common
     */
    private function cloze(array $s, string $lessonId, string $id, string $at, array $common): Step
    {
        $text = (string) $this->string($s, 'text', $at);
        $text = (string) preg_replace('/_{3,}/', Step::GAP, $text);
        if (1 !== substr_count($text, Step::GAP)) {
            throw new ContentException($at.': text braucht genau eine Lücke (___).');
        }
        $answers = $s['answer'] ?? null;
        $answers = $this->texts(\is_array($answers) ? $answers : [$answers], 1, 8, $at.' answer');

        return new Step(Step::CLOZE, $lessonId, $id,
            text: $text,
            answers: $answers,
            solution: $answers[0],
            hint: $common['hint'], explain: $common['explain'],
        );
    }

    /**
     * write: selbst einen Satz formulieren, in dem einer der Wortstämme aus use vorkommt.
     *
     * @param array<mixed>               $s
     * @param array<string, string|null> $common
     */
    private function write(array $s, string $lessonId, string $id, string $at, array $common): Step
    {
        $use = $s['use'] ?? null;
        $stems = $this->texts(\is_array($use) ? $use : [$use], 1, 6, $at.' use');
        foreach ($stems as $stem) {
            if (mb_strlen($stem) < 3 || preg_match('/\s/u', $stem)) {
                throw new ContentException(\sprintf('%s: use „%s“ ist ein Wortstamm ohne Leerzeichen, mindestens 3 Zeichen.', $at, $stem));
            }
        }
        $min = $s['min_words'] ?? 5;
        if (!\is_int($min) || $min < 1 || $min > 40) {
            throw new ContentException($at.': min_words ist eine Zahl von 1 bis 40.');
        }

        return new Step(Step::WRITE, $lessonId, $id,
            text: $this->string($s, 'task', $at),
            solution: $this->string($s, 'solution', $at),
            stems: $stems,
            minWords: $min,
            hint: $common['hint'], explain: $common['explain'],
        );
    }

    /** anim: Name einer fertigen Szene aus Step::ANIMS. */
    private function anim(array $s, string $at): ?string
    {
        $anim = $this->string($s, 'anim', $at, required: false);
        if (null !== $anim && !\in_array($anim, Step::ANIMS, true)) {
            throw new ContentException(\sprintf('%s: anim „%s“ gibt es nicht (%s).', $at, $anim, implode(', ', Step::ANIMS)));
        }

        return $anim;
    }

    /** @return list<string> */
    private function texts(mixed $list, int $min, int $max, string $at): array
    {
        if (!\is_array($list) || !array_is_list($list) || \count($list) < $min || \count($list) > $max) {
            throw new ContentException(\sprintf('%s: braucht %d bis %d Einträge.', $at, $min, $max));
        }
        $out = array_map(static fn (mixed $v): string => \is_scalar($v) && '' !== trim((string) $v) ? (string) $v : throw new ContentException($at.': Einträge müssen Text sein.'), $list);
        if (\count(array_unique($out)) !== \count($out)) {
            throw new ContentException($at.': doppelte Einträge.');
        }

        return $out;
    }

    /**
     * @param array<mixed>               $s
     * @param array<string, string|null> $common
     */
    private function choice(array $s, string $type, string $lessonId, string $id, string $at, array $common): Step
    {
        ['options' => $options, 'answers' => $answers] = $this->options($s, $at);
        $code = $this->string($s, 'code', $at, required: Step::PREDICT === $type);

        return new Step($type, $lessonId, $id,
            text: $this->string($s, 'question', $at, required: Step::CHOICE === $type) ?? 'Was gibt dieser Befehl aus?',
            code: $code,
            graph: isset($s['graph']) ? Graph::normalize($s['graph'], $at) : null,
            anim: $this->anim($s, $at),
            options: $options,
            answers: $answers,
            hint: $common['hint'],
            explain: $common['explain'],
        );
    }

    /**
     * @param array<mixed> $s
     *
     * @return array{options: list<string>, answers: list<string>}
     */
    private function options(array $s, string $at): array
    {
        $options = $s['options'] ?? null;
        if (!\is_array($options) || !array_is_list($options) || \count($options) < 2 || \count($options) > 6) {
            throw new ContentException($at.': options braucht 2 bis 6 Einträge.');
        }
        $options = array_map(static fn (mixed $o): string => \is_scalar($o) ? (string) $o : throw new ContentException($at.': options dürfen nur Text sein.'), $options);
        if (\count(array_unique($options)) !== \count($options)) {
            throw new ContentException($at.': options enthält doppelte Einträge.');
        }
        $answers = $s['answer'] ?? null;
        $answers = \is_array($answers) ? array_values($answers) : [$answers];
        foreach ($answers as $answer) {
            if (!\is_scalar($answer) || !\in_array((string) $answer, $options, true)) {
                throw new ContentException(\sprintf('%s: answer „%s“ steht nicht in options.', $at, \is_scalar($answer) ? $answer : '?'));
            }
        }

        return ['options' => $options, 'answers' => array_map('strval', $answers)];
    }

    /** @return list<array<string, mixed>> */
    private function rules(mixed $rules, string $at): array
    {
        if (!\is_array($rules) || !array_is_list($rules) || [] === $rules) {
            throw new ContentException($at.': braucht mindestens eine Regel.');
        }
        $out = [];
        foreach ($rules as $i => $rule) {
            if (\is_string($rule)) {
                $rule = ['tokens' => $rule];
            }
            if (!\is_array($rule) || [] === $rule) {
                throw new ContentException(\sprintf('%s[%d]: leere Regel.', $at, $i));
            }
            $this->onlyKeys($rule, AnswerChecker::RULE_KINDS, \sprintf('%s[%d]', $at, $i));
            foreach ($rule as $kind => $value) {
                $values = \is_array($value) ? $value : [$value];
                if ('tokens' === $kind && \is_array($value)) {
                    // Liste von Tokens: wird beim Prüfen wieder zu einem Befehl zusammengesetzt
                    $values = [$value];
                }
                foreach ($values as $v) {
                    if (!(\is_string($v) || (\is_array($v) && 'tokens' === $kind)) || [] === $v || '' === $v) {
                        throw new ContentException(\sprintf('%s[%d]: %s braucht Text.', $at, $i, $kind));
                    }
                }
                if ('regex' === $kind && false === @preg_match(AnswerChecker::regexPattern((string) $value), '')) {
                    throw new ContentException(\sprintf('%s[%d]: regex lässt sich nicht kompilieren: %s', $at, $i, $value));
                }
            }
            $out[] = $rule;
        }

        return $out;
    }

    /** @return array<string, string> */
    private function scenario(mixed $scenario, string $at): array
    {
        if (null === $scenario) {
            return [];
        }
        if (!\is_array($scenario) || array_is_list($scenario)) {
            throw new ContentException($at.': scenario muss eine Zuordnung „Befehl: Ausgabe“ sein.');
        }
        $out = [];
        foreach ($scenario as $command => $output) {
            if (!\is_string($output) && null !== $output) {
                throw new ContentException(\sprintf('%s: scenario „%s“ braucht Text als Ausgabe.', $at, $command));
            }
            $out[AnswerChecker::normalizeSpace((string) $command)] = rtrim((string) $output, "\n");
        }

        return $out;
    }

    /** @param array<mixed> $data */
    private function string(array $data, string $key, string $at, bool $required = true): ?string
    {
        $value = $data[$key] ?? null;
        if (null === $value) {
            return $required ? throw new ContentException(\sprintf('%s: %s fehlt.', $at, $key)) : null;
        }
        if (!\is_scalar($value)) {
            throw new ContentException(\sprintf('%s: %s muss Text sein.', $at, $key));
        }
        $value = (string) $value;
        if ($required && '' === trim($value)) {
            throw new ContentException(\sprintf('%s: %s ist leer.', $at, $key));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     * @param list<string> $allowed
     */
    private function onlyKeys(array $data, array $allowed, string $at): void
    {
        $unknown = array_diff(array_map('strval', array_keys($data)), $allowed);
        if ([] !== $unknown) {
            throw new ContentException(\sprintf('%s: unbekannte Schlüssel %s (erlaubt: %s).', $at, implode(', ', $unknown), implode(', ', $allowed)));
        }
    }
}

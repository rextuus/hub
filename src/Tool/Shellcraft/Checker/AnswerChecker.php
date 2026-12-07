<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Checker;

use App\Tool\Shellcraft\Content\Step;
use App\Tool\Shellcraft\Math\NumberAnswer;

/**
 * Prüft Antworten gegen die Regeln einer Aufgabe.
 *
 * `accept` (bzw. `goal` beim Terminal) ist eine Liste von Alternativen; eine passende Alternative reicht. Eine
 * Alternative besteht aus einer oder mehreren Bedingungen, die alle gelten müssen:
 *
 * - exact:        gleicher Text, Leerzeichen zusammengefasst
 * - tokens:       wie eine Shell zerlegt; Kurzschalter aufgefaltet (-rn = -r -n), Reihenfolge der Schalter egal,
 *                 Anführungszeichen egal, Schrägstrich am Ende eines Pfads egal. Der Normalfall.
 * - regex:        regulärer Ausdruck auf die ganze Eingabe (ohne Begrenzer, Groß-/Kleinschreibung zählt)
 * - contains / not_contains: Text kommt (nicht) vor, Leerzeichen zusammengefasst; für fix-Aufgaben
 */
final class AnswerChecker
{
    public const array RULE_KINDS = ['exact', 'tokens', 'regex', 'contains', 'not_contains'];

    /** @param string|list<string> $answer */
    public function check(Step $step, string|array $answer): bool
    {
        return match (true) {
            $step->isChoice() => $this->checkChoice($step, (array) $answer),
            Step::SPOT === $step->type => $this->checkChoice($step, (array) $answer),
            Step::ORDER === $step->type => array_map('strval', (array) $answer) === array_map('strval', array_keys($step->items)),
            Step::MATCH === $step->type => $this->checkMatch($step, (array) $answer),
            Step::TERMINAL === $step->type => $this->matches($step->goal, (string) $answer),
            Step::COMMAND === $step->type, Step::FIX === $step->type => $this->matches($step->accept, (string) $answer),
            Step::NUMBER === $step->type => NumberAnswer::matches($step->answers, (string) $answer, $step->tolerance),
            Step::CLOZE === $step->type => \in_array(self::word((string) $answer), array_map(self::word(...), $step->answers), true),
            Step::WRITE === $step->type => self::usesWord($step, (string) $answer),
            default => false,
        };
    }

    /** cloze: Vergleichsform eines eingesetzten Worts – klein, Leerzeichen zusammengefasst, Satzzeichen am Rand weg. */
    public static function word(string $text): string
    {
        return mb_strtolower(trim(self::normalizeSpace($text), " \t.,;:!?\"'„“‚‘»«()"));
    }

    /** write: Einer der Wortstämme kommt am Anfang eines Worts vor, und der Satz hat genug Wörter. */
    public static function usesWord(Step $step, string $text): bool
    {
        $words = preg_split('/[^\p{L}\p{N}-]+/u', mb_strtolower($text), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        if (\count($words) < $step->minWords) {
            return false;
        }
        foreach ($step->stems as $stem) {
            $stem = mb_strtolower($stem);
            foreach ($words as $word) {
                // auch in Zusammensetzungen wie „Diffamierungskampagne“ oder „un-diffamierbar“
                if (str_contains($word, $stem)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param list<string> $selected */
    private function checkChoice(Step $step, array $selected): bool
    {
        $selected = array_values(array_unique(array_map('strval', $selected)));
        sort($selected);
        $answers = $step->answers;
        sort($answers);

        return $selected === $answers;
    }

    /**
     * match: $pairs ordnet jedem linken Eintrag (Index) einen rechten zu (Index in $step->pairs). Richtig, wenn jeder
     * linke Eintrag seinen eigenen rechten hat.
     *
     * @param array<int|string, int|string> $pairs
     */
    private function checkMatch(Step $step, array $pairs): bool
    {
        if (\count($pairs) !== \count($step->pairs)) {
            return false;
        }
        foreach (array_keys($step->pairs) as $i) {
            if ((string) ($pairs[$i] ?? '') !== (string) $i) {
                return false;
            }
        }

        return true;
    }

    /** @param list<array<string, mixed>> $alternatives */
    public function matches(array $alternatives, string $input): bool
    {
        foreach ($alternatives as $conditions) {
            $ok = true;
            foreach ($conditions as $kind => $expected) {
                if (!$this->condition($kind, $expected, $input)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return true;
            }
        }

        return false;
    }

    private function condition(string $kind, mixed $expected, string $input): bool
    {
        return match ($kind) {
            'exact' => self::normalizeSpace($input) === self::normalizeSpace((string) $expected),
            'tokens' => self::canonical($input) === self::canonical(\is_array($expected) ? self::join($expected) : (string) $expected),
            'regex' => 1 === preg_match(self::regexPattern((string) $expected), trim($input)),
            'contains' => array_reduce((array) $expected, fn (bool $c, string $n): bool => $c && str_contains(self::normalizeSpace($input), self::normalizeSpace($n)), true),
            'not_contains' => array_reduce((array) $expected, fn (bool $c, string $n): bool => $c && !str_contains(self::normalizeSpace($input), self::normalizeSpace($n)), true),
            default => false,
        };
    }

    public static function normalizeSpace(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** Der reguläre Ausdruck aus dem Inhalt, mit Begrenzer und Unicode-Modus. */
    public static function regexPattern(string $regex): string
    {
        return '~'.str_replace('~', '\~', $regex).'~u';
    }

    /**
     * Vergleichsform eines Befehls: je Teilbefehl (getrennt durch Operatoren) der Befehlsname, die sortierten
     * Schalter und die übrigen Argumente in Reihenfolge.
     *
     * @return list<mixed>
     */
    public static function canonical(string $line): array
    {
        $out = [];
        $segment = [];
        $flush = static function () use (&$out, &$segment): void {
            if ([] === $segment) {
                return;
            }
            $name = array_shift($segment);
            $flags = [];
            $args = [];
            foreach ($segment as $token) {
                if (preg_match('/^-([A-Za-z]{2,})$/', $token, $m)) {
                    foreach (str_split($m[1]) as $letter) {
                        $flags[] = '-'.$letter;
                    }
                } elseif (preg_match('/^(--[^=]+)=(.*)$/', $token, $m)) {
                    $flags[] = $m[1];
                    $args[] = $m[2];
                } elseif (\strlen($token) > 1 && str_starts_with($token, '-') && !is_numeric($token)) {
                    $flags[] = $token;
                } else {
                    $args[] = \strlen($token) > 1 ? rtrim($token, '/') : $token;
                }
            }
            sort($flags);
            $out[] = [$name, $flags, $args];
            $segment = [];
        };

        foreach (ShellTokenizer::tokenize($line) as $token) {
            if ($token['op']) {
                $flush();
                $out[] = $token['value'];
            } else {
                $segment[] = $token['value'];
            }
        }
        $flush();

        return $out;
    }

    /** @param list<string> $tokens */
    private static function join(array $tokens): string
    {
        return implode(' ', array_map(
            static fn (string $t): string => \in_array($t, ['|', '||', '&&', ';', '&', '>', '>>', '<', '2>', '2>&1'], true) || preg_match('/^[\w.\/:=@%+,-]+$/', $t)
                ? $t
                : "'".str_replace("'", "'\\''", $t)."'",
            $tokens,
        ));
    }
}

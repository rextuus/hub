<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Math;

/**
 * Prüft Eingaben im Aufgabentyp number (Bereich Mathe).
 *
 * - **Zahlen:** Die Eingabe darf rechnen (`3/4`, `2√3`, `1,5`, `pi/2`). Mehrere Lösungen trennt man mit `;`
 *   (`x = 2; x = -3`), Reihenfolge egal; `x =`, `x₁ =`, `L = {…}` werden ignoriert.
 * - **Terme:** Enthält die Musterlösung x (`3x^2 - 2`), wird die Eingabe an mehreren Stellen mit ihr verglichen –
 *   `-2 + 3x²` und `3*x^2-2` sind also beide richtig. `f'(x) =` oder `y =` davor werden ignoriert.
 */
final class NumberAnswer
{
    /** Stellen für den Termvergleich: krumm, damit Zufallstreffer praktisch ausgeschlossen sind. */
    private const array SAMPLES = [-2.71, -1.37, -0.43, 0.29, 0.83, 1.61, 2.47, 3.19];

    /**
     * Liest die Eingabe. null = nicht lesbar (zählt nicht als Fehlversuch, der Player zeigt $error).
     *
     * @return list<Expression>|null
     */
    public static function read(string $input, ?string &$error = null): ?array
    {
        $input = trim(str_replace(['{', '}', '⋁', '∨'], ['', '', ';', ';'], $input));
        $input = (string) preg_replace('/^[lL]\s*=\s*/', '', $input);
        $parts = preg_split('/\s*(?:;|\||\bund\b|\boder\b)\s*/u', $input) ?: [];
        $out = [];
        foreach ($parts as $part) {
            // „x = 2“, „x_1 = 2“, „x₁=2“, „f'(x) = 3x“, „y = …“ → nur die rechte Seite
            $part = (string) preg_replace('/^(?:[a-z](?:_?\d|[₀-₉])?|[a-z]\'*\(x\))\s*=\s*/u', '', trim($part));
            if ('' === $part) {
                continue;
            }
            try {
                $out[] = Expression::parse($part);
            } catch (\InvalidArgumentException $e) {
                $error = str_contains($part, ',') && preg_match('/\d,\s+\d|\d\s*,\s*-/', $part)
                    ? 'Mehrere Lösungen bitte mit ; trennen (das Komma ist das Dezimalkomma).'
                    : $e->getMessage();

                return null;
            }
        }
        if ([] === $out) {
            $error = 'Gib eine Zahl oder einen Term ein.';

            return null;
        }

        return $out;
    }

    /**
     * @param list<string> $expected Musterlösung(en) als Ausdrücke
     * @param float|null   $tolerance absolute Toleranz (z. B. 0.005 für „auf zwei Stellen gerundet“)
     */
    public static function matches(array $expected, string $input, ?float $tolerance = null): bool
    {
        $given = self::read($input);
        if (null === $given || \count($given) !== \count($expected)) {
            return false;
        }
        $expected = array_map(Expression::parse(...), $expected);
        if (1 === \count($expected) && $expected[0]->usesX()) {
            return self::sameTerm($expected[0], $given[0], $tolerance);
        }
        if (array_filter($given, static fn (Expression $e): bool => $e->usesX())) {
            return false;
        }
        $want = array_map(static fn (Expression $e): float => $e->evaluate(), $expected);
        $have = array_map(static fn (Expression $e): float => $e->evaluate(), $given);
        sort($want);
        sort($have);
        foreach ($want as $i => $w) {
            if (!self::close($w, $have[$i], $tolerance)) {
                return false;
            }
        }

        return true;
    }

    private static function sameTerm(Expression $want, Expression $have, ?float $tolerance): bool
    {
        $compared = 0;
        foreach (self::SAMPLES as $x) {
            $w = $want->evaluate($x);
            if (is_nan($w)) {
                continue;
            }
            if (!self::close($w, $have->evaluate($x), $tolerance)) {
                return false;
            }
            ++$compared;
        }

        return $compared >= 3;
    }

    private static function close(float $want, float $have, ?float $tolerance): bool
    {
        if (is_nan($have)) {
            return false;
        }

        return abs($want - $have) <= ($tolerance ?? 1e-6 * max(1.0, abs($want)));
    }
}

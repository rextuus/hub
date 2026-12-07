<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Math;

/**
 * Ein Rechenausdruck in Taschenrechner-Schreibweise, sicher ausgewertet (kein eval): Zahlen mit Punkt oder Komma,
 * + − · / ^, Klammern, die Variable x, die Konstanten pi/π und e, die Funktionen sqrt/√, sin, cos, tan, ln, log/lg
 * (Basis 10), exp und abs sowie ² und ³. Malpunkte darf man weglassen: `2x`, `3(x+1)`, `2pi`, `(x-1)(x+1)`.
 *
 * Wie in der Schule bindet ^ stärker als das Vorzeichen (−2^2 = −4) und rechts zuerst (2^3^2 = 2^9). Ein direkt
 * folgendes x gehört noch zum Exponenten: `e^3x` = e^(3x), `e^-x` = e^(−x).
 * Für Lerninhalte (Graphen, Musterlösungen) und für Eingaben der Lernenden (Aufgabentyp number).
 */
final class Expression
{
    private const array FUNCTIONS = ['sqrt', 'sin', 'cos', 'tan', 'ln', 'log', 'lg', 'exp', 'abs'];

    /** @var list<array{0: string, 1: string|float}> */
    private array $tokens = [];
    private int $pos = 0;

    /** @param array<mixed> $tree */
    private function __construct(private array $tree = [])
    {
    }

    /** @throws \InvalidArgumentException wenn der Ausdruck nicht lesbar ist */
    public static function parse(string $input): self
    {
        $parser = new self();
        $parser->tokens = self::tokenize($input);
        if ([] === $parser->tokens) {
            throw new \InvalidArgumentException('Leerer Ausdruck.');
        }
        $tree = $parser->sum();
        if ($parser->pos < \count($parser->tokens)) {
            throw new \InvalidArgumentException(\sprintf('Unerwartetes „%s“.', $parser->tokens[$parser->pos][1]));
        }

        return new self($tree);
    }

    /** Wert an der Stelle x; NAN, wenn er dort nicht definiert ist (Division durch 0, Wurzel aus Negativem …). */
    public function evaluate(float $x = 0.0): float
    {
        $value = self::run($this->tree, $x);

        return is_finite($value) ? $value : \NAN;
    }

    public function usesX(): bool
    {
        return self::hasX($this->tree);
    }

    // ------------------------------------------------------------------ Zerlegen

    /** @return list<array{0: string, 1: string|float}> */
    private static function tokenize(string $input): array
    {
        $s = str_replace(['−', '–', '·', '×', '⋅', '÷', 'π', '²', '³', '√'], ['-', '-', '*', '*', '*', '/', 'pi', '^2', '^3', 'sqrt'], mb_strtolower(trim($input)));
        $tokens = [];
        $n = \strlen($s);
        for ($i = 0; $i < $n;) {
            $c = $s[$i];
            if (ctype_space($c)) {
                ++$i;
                continue;
            }
            if (ctype_digit($c) || (('.' === $c || ',' === $c) && $i + 1 < $n && ctype_digit($s[$i + 1]))) {
                preg_match('/\G\d*(?:[.,]\d+)?/', $s, $m, 0, $i);
                $tokens[] = ['num', (float) str_replace(',', '.', $m[0])];
                $i += \strlen($m[0]);
                continue;
            }
            if (ctype_alpha($c)) {
                preg_match('/\G[a-z]+/', $s, $m, 0, $i);
                $word = $m[0];
                $i += \strlen($word);
                // Wörter zerlegen, die aus weggelassenen Malpunkten entstehen: „xpi“, „2pix“, „xsqrt“
                while ('' !== $word) {
                    foreach ([...self::FUNCTIONS, 'pi', 'e', 'x'] as $known) {
                        if (str_starts_with($word, $known)) {
                            $tokens[] = \in_array($known, self::FUNCTIONS, true) ? ['fn', $known] : ['id', $known];
                            $word = substr($word, \strlen($known));
                            continue 2;
                        }
                    }
                    throw new \InvalidArgumentException(\sprintf('Unbekannt: „%s“.', $word));
                }
                continue;
            }
            if (str_contains('+-*/^()', $c)) {
                $tokens[] = ['op', $c];
                ++$i;
                continue;
            }
            throw new \InvalidArgumentException(\sprintf('Unerwartetes Zeichen „%s“.', $c));
        }

        return $tokens;
    }

    // ------------------------------------------------------------------ Grammatik
    // sum     := product (('+' | '-') product)*
    // product := unary (('*' | '/') unary | implizit unary)*
    // unary   := '-' unary | '+' unary | power
    // power   := atom ('^' unary)?
    // atom    := Zahl | x | pi | e | fn atom | '(' sum ')'

    /** @return array<mixed> */
    private function sum(): array
    {
        $left = $this->product();
        while ($this->peekOp('+') || $this->peekOp('-')) {
            $op = $this->tokens[$this->pos++][1];
            $left = [$op, $left, $this->product()];
        }

        return $left;
    }

    /** @return array<mixed> */
    private function product(): array
    {
        $left = $this->unary();
        while (true) {
            if ($this->peekOp('*') || $this->peekOp('/')) {
                $op = $this->tokens[$this->pos++][1];
                $left = [$op, $left, $this->unary()];
            } elseif ($this->startsAtom()) {
                $left = ['*', $left, $this->power()];
            } else {
                return $left;
            }
        }
    }

    /** @return array<mixed> */
    private function unary(): array
    {
        if ($this->peekOp('-')) {
            ++$this->pos;

            return ['neg', $this->unary()];
        }
        if ($this->peekOp('+')) {
            ++$this->pos;

            return $this->unary();
        }

        return $this->power();
    }

    /** @return array<mixed> */
    private function power(): array
    {
        $base = $this->atom();
        if ($this->peekOp('^')) {
            ++$this->pos;
            $exponent = $this->unary();
            // „e^3x“ meint e^(3x), so wie man es von Hand schreibt
            while (['id', 'x'] === ($this->tokens[$this->pos] ?? null)) {
                ++$this->pos;
                $exponent = ['*', $exponent, ['x']];
            }

            return ['^', $base, $exponent];
        }

        return $base;
    }

    /** @return array<mixed> */
    private function atom(): array
    {
        $token = $this->tokens[$this->pos++] ?? throw new \InvalidArgumentException('Ausdruck endet zu früh.');

        return match (true) {
            'num' === $token[0] => ['num', $token[1]],
            'id' === $token[0] => 'x' === $token[1] ? ['x'] : ['num', 'pi' === $token[1] ? \M_PI : \M_E],
            'fn' === $token[0] => ['fn', $token[1], $this->peekOp('^') ? throw new \InvalidArgumentException('Schreibe z. B. (sin(x))^2.') : $this->fnArgument()],
            '(' === $token[1] => $this->closing($this->sum()),
            default => throw new \InvalidArgumentException(\sprintf('Unerwartetes „%s“.', $token[1])),
        };
    }

    /**
     * Argument einer Funktion: in Klammern oder ein einzelnes Glied mit Potenz (sqrt2, sin x², √3x = √3 · x).
     *
     * @return array<mixed>
     */
    private function fnArgument(): array
    {
        return $this->power();
    }

    /**
     * @param array<mixed> $inner
     *
     * @return array<mixed>
     */
    private function closing(array $inner): array
    {
        if (!$this->peekOp(')')) {
            throw new \InvalidArgumentException('Klammer nicht geschlossen.');
        }
        ++$this->pos;

        return $inner;
    }

    private function peekOp(string $op): bool
    {
        $t = $this->tokens[$this->pos] ?? null;

        return null !== $t && 'op' === $t[0] && $op === $t[1];
    }

    private function startsAtom(): bool
    {
        $t = $this->tokens[$this->pos] ?? null;

        return null !== $t && ('op' !== $t[0] || '(' === $t[1]);
    }

    // ------------------------------------------------------------------ Rechnen

    /** @param array<mixed> $n */
    private static function run(array $n, float $x): float
    {
        return match ($n[0]) {
            'num' => (float) $n[1],
            'x' => $x,
            'neg' => -self::run($n[1], $x),
            '+' => self::run($n[1], $x) + self::run($n[2], $x),
            '-' => self::run($n[1], $x) - self::run($n[2], $x),
            '*' => self::run($n[1], $x) * self::run($n[2], $x),
            '/' => 0.0 == ($d = self::run($n[2], $x)) ? \NAN : self::run($n[1], $x) / $d,
            '^' => self::pow(self::run($n[1], $x), self::run($n[2], $x)),
            'fn' => self::fn($n[1], self::run($n[2], $x)),
        };
    }

    private static function pow(float $base, float $exp): float
    {
        if ($base < 0 && floor($exp) != $exp) {
            // ungerade Wurzel aus negativer Zahl: (−8)^(1/3) = −2
            $inverse = 1 / $exp;
            if (abs($inverse - round($inverse)) < 1e-9 && 1 === ((int) round($inverse)) % 2) {
                return -((-$base) ** $exp);
            }

            return \NAN;
        }
        if (0.0 == $base && $exp < 0) {
            return \NAN;
        }

        return $base ** $exp;
    }

    private static function fn(string $name, float $v): float
    {
        return match ($name) {
            'sqrt' => $v < 0 ? \NAN : sqrt($v),
            'sin' => sin($v),
            'cos' => cos($v),
            'tan' => abs(cos($v)) < 1e-12 ? \NAN : tan($v),
            'ln' => $v <= 0 ? \NAN : log($v),
            'log', 'lg' => $v <= 0 ? \NAN : log10($v),
            'exp' => exp($v),
            'abs' => abs($v),
        };
    }

    /** @param array<mixed> $n */
    private static function hasX(array $n): bool
    {
        foreach ($n as $child) {
            if (\is_array($child) && self::hasX($child)) {
                return true;
            }
        }

        return 'x' === $n[0];
    }
}

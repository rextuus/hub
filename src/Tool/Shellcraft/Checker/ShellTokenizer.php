<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Checker;

/**
 * Zerlegt eine Befehlszeile wie eine Shell: Leerzeichen trennen, '…' und "…" halten zusammen (die Anführungszeichen
 * fallen weg), \ schützt das nächste Zeichen. Operatoren (| || && ; & > >> < 2> 2>&1) werden eigene Tokens, auch
 * ohne Leerzeichen davor (`ls|wc`). Keine Variablen- oder Glob-Auflösung: Es geht nur ums Vergleichen.
 */
final class ShellTokenizer
{
    /** @return list<array{value: string, op: bool}> */
    public static function tokenize(string $line): array
    {
        $tokens = [];
        $current = '';
        $hasToken = false;
        $len = \strlen($line);
        $push = static function () use (&$tokens, &$current, &$hasToken): void {
            if ($hasToken) {
                $tokens[] = ['value' => $current, 'op' => false];
            }
            $current = '';
            $hasToken = false;
        };

        for ($i = 0; $i < $len; ++$i) {
            $c = $line[$i];
            if (' ' === $c || "\t" === $c || "\n" === $c) {
                $push();
                continue;
            }
            if ("'" === $c) {
                $end = strpos($line, "'", $i + 1);
                $current .= false === $end ? substr($line, $i + 1) : substr($line, $i + 1, $end - $i - 1);
                $hasToken = true;
                $i = false === $end ? $len : $end;
                continue;
            }
            if ('"' === $c) {
                for (++$i; $i < $len && '"' !== $line[$i]; ++$i) {
                    if ('\\' === $line[$i] && $i + 1 < $len && str_contains('"\\$`', $line[$i + 1])) {
                        ++$i;
                    }
                    $current .= $line[$i];
                }
                $hasToken = true;
                continue;
            }
            if ('\\' === $c) {
                if ($i + 1 < $len) {
                    $current .= $line[++$i];
                    $hasToken = true;
                }
                continue;
            }
            if (str_contains('|&;<>', $c)) {
                // 2> und 2>&1: die Ziffer davor gehört zum Operator
                $prefix = '';
                if (('>' === $c || '<' === $c) && $hasToken && \in_array($current, ['1', '2', '&'], true)) {
                    $prefix = $current;
                    $current = '';
                    $hasToken = false;
                }
                $push();
                $op = $c;
                $next = $line[$i + 1] ?? '';
                if (('|' === $c && '|' === $next) || ('&' === $c && '&' === $next) || ('>' === $c && '>' === $next)) {
                    $op .= $next;
                    ++$i;
                } elseif ('>' === $c && '&' === $next && ctype_digit($line[$i + 2] ?? '')) {
                    $op .= '&'.$line[$i + 2];
                    $i += 2;
                }
                $tokens[] = ['value' => $prefix.$op, 'op' => true];
                continue;
            }
            $current .= $c;
            $hasToken = true;
        }
        $push();

        return $tokens;
    }
}

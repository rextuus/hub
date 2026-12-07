<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Math;

use App\Tool\Shellcraft\Content\ContentException;

/**
 * Funktionsgraph für Lerninhalte (Feld `graph:` in Mathe-Lektionen), als SVG auf dem Server gezeichnet – kein JS,
 * scharf auf jedem Bildschirm, Farben aus dem Stylesheet (.sc-graph).
 *
 * ```yaml
 * graph:
 *   x: [-3, 3]                 # sichtbarer Bereich (Standard -5…5)
 *   y: [-2, 6]
 *   functions:                 # Taschenrechner-Schreibweise (Expression)
 *     - x^2 - 1                # Kurzform
 *     - { f: 2x, label: "f'", dashed: true }
 *   points: [[1, 0], [-1, 0, "N"]]   # optional mit Beschriftung
 *   area: { f: 1, from: -1, to: 1 }  # Fläche zwischen Kurve Nr. 1 und x-Achse
 * ```
 */
final class Graph
{
    private const int WIDTH = 480;
    private const int SAMPLES = 360;

    /**
     * Prüft und vereinheitlicht die Angaben aus der Lektionsdatei.
     *
     * @return array{x: array{0: float, 1: float}, y: array{0: float, 1: float}, functions: list<array{f: string, label: ?string, dashed: bool}>, points: list<array{0: float, 1: float, 2: ?string}>, area: ?array{f: int, from: float, to: float}}
     */
    public static function normalize(mixed $spec, string $at): array
    {
        if (!\is_array($spec) || array_is_list($spec)) {
            throw new ContentException($at.': graph braucht functions (und optional x, y, points, area).');
        }
        $unknown = array_diff(array_keys($spec), ['x', 'y', 'functions', 'points', 'area']);
        if ([] !== $unknown) {
            throw new ContentException(\sprintf('%s graph: unbekannte Schlüssel %s.', $at, implode(', ', $unknown)));
        }
        $range = static function (string $key) use ($spec, $at): array {
            $r = $spec[$key] ?? [-5, 5];
            if (!\is_array($r) || 2 !== \count($r) || !is_numeric($r[0] ?? null) || !is_numeric($r[1] ?? null) || $r[0] >= $r[1]) {
                throw new ContentException(\sprintf('%s graph: %s ist [von, bis] mit von < bis.', $at, $key));
            }

            return [(float) $r[0], (float) $r[1]];
        };
        $functions = [];
        foreach ((array) ($spec['functions'] ?? []) as $i => $fn) {
            $fn = \is_array($fn) ? $fn : ['f' => $fn];
            $unknownFn = array_diff(array_keys($fn), ['f', 'label', 'dashed']);
            if ([] !== $unknownFn || !\is_scalar($fn['f'] ?? null)) {
                throw new ContentException(\sprintf('%s graph functions[%d]: erwartet einen Term oder {f, label, dashed}.', $at, $i));
            }
            try {
                Expression::parse((string) $fn['f']);
            } catch (\InvalidArgumentException $e) {
                throw new ContentException(\sprintf('%s graph functions[%d]: „%s“ – %s', $at, $i, $fn['f'], $e->getMessage()));
            }
            $functions[] = ['f' => (string) $fn['f'], 'label' => isset($fn['label']) ? (string) $fn['label'] : null, 'dashed' => (bool) ($fn['dashed'] ?? false)];
        }
        $points = [];
        foreach ((array) ($spec['points'] ?? []) as $i => $p) {
            if (!\is_array($p) || \count($p) < 2 || \count($p) > 3 || !is_numeric($p[0] ?? null) || !is_numeric($p[1] ?? null)) {
                throw new ContentException(\sprintf('%s graph points[%d]: erwartet [x, y] oder [x, y, "Text"].', $at, $i));
            }
            $points[] = [(float) $p[0], (float) $p[1], isset($p[2]) ? (string) $p[2] : null];
        }
        if ([] === $functions && [] === $points) {
            throw new ContentException($at.' graph: braucht mindestens eine Funktion oder einen Punkt.');
        }
        $area = null;
        if (isset($spec['area'])) {
            $a = $spec['area'];
            if (!\is_array($a) || !\is_int($a['f'] ?? null) || $a['f'] < 1 || $a['f'] > \count($functions) || !is_numeric($a['from'] ?? null) || !is_numeric($a['to'] ?? null) || $a['from'] >= $a['to']) {
                throw new ContentException($at.' graph: area ist {f: Nummer der Funktion, from, to}.');
            }
            $area = ['f' => $a['f'] - 1, 'from' => (float) $a['from'], 'to' => (float) $a['to']];
        }

        return ['x' => $range('x'), 'y' => $range('y'), 'functions' => $functions, 'points' => $points, 'area' => $area];
    }

    /** @param array<string, mixed> $g normalisierte Angaben (normalize) */
    public static function svg(array $g): string
    {
        [$x0, $x1] = $g['x'];
        [$y0, $y1] = $g['y'];
        $w = self::WIDTH;
        $h = (int) max(180, min(400, round($w * ($y1 - $y0) / ($x1 - $x0))));
        $sx = static fn (float $x): float => round(($x - $x0) / ($x1 - $x0) * $w, 2);
        $sy = static fn (float $y): float => round($h - ($y - $y0) / ($y1 - $y0) * $h, 2);

        $out = [];
        // Raster und Achsen
        $grid = [];
        $labels = [];
        $stepX = self::tickStep($x1 - $x0);
        $stepY = self::tickStep($y1 - $y0);
        $axisY = $sy(max($y0, min($y1, 0.0)));
        $axisX = $sx(max($x0, min($x1, 0.0)));
        for ($x = ceil($x0 / $stepX) * $stepX; $x <= $x1 + 1e-9; $x += $stepX) {
            $grid[] = \sprintf('M%s 0V%d', $sx($x), $h);
            if (abs($x) > 1e-9) {
                $labels[] = \sprintf('<text x="%s" y="%s" text-anchor="middle">%s</text>', $sx($x), min($h - 4, $axisY + 16), self::num($x));
            }
        }
        for ($y = ceil($y0 / $stepY) * $stepY; $y <= $y1 + 1e-9; $y += $stepY) {
            $grid[] = \sprintf('M0 %sH%d', $sy($y), $w);
            if (abs($y) > 1e-9) {
                $labels[] = \sprintf('<text x="%s" y="%s" text-anchor="end">%s</text>', max(14, $axisX - 6), $sy($y) + 4, self::num($y));
            }
        }
        $out[] = '<path class="sc-graph__grid" d="'.implode('', $grid).'"/>';

        $clip = 'sc-graph-'.substr(md5(serialize($g)), 0, 8);
        $out[] = \sprintf('<clipPath id="%s"><rect x="0" y="0" width="%d" height="%d"/></clipPath><g clip-path="url(#%1$s)">', $clip, $w, $h);
        $labelsOut = [];

        // Fläche
        if (null !== $g['area']) {
            $fn = Expression::parse($g['functions'][$g['area']['f']]['f']);
            $from = max($x0, $g['area']['from']);
            $to = min($x1, $g['area']['to']);
            $pts = [\sprintf('%s,%s', $sx($from), $axisY)];
            for ($i = 0; $i <= 120; ++$i) {
                $x = $from + ($to - $from) * $i / 120;
                $y = $fn->evaluate($x);
                if (!is_nan($y)) {
                    $pts[] = \sprintf('%s,%s', $sx($x), $sy(max($y0 - 1, min($y1 + 1, $y))));
                }
            }
            $pts[] = \sprintf('%s,%s', $sx($to), $axisY);
            $out[] = '<polygon class="sc-graph__area" points="'.implode(' ', $pts).'"/>';
        }
        $axes = [];
        $axes[] = \sprintf('<path class="sc-graph__axis" d="M0 %1$sH%2$d M%3$s 0V%4$d"/>', $axisY, $w, $axisX, $h);
        $axes[] = \sprintf('<path class="sc-graph__arrow" d="M%1$d %2$s l-7 -4v8z M%3$s 0 l-4 7h8z"/>', $w, $axisY, $axisX);
        $axes[] = \sprintf('<text class="sc-graph__name" x="%d" y="%s" text-anchor="end">x</text><text class="sc-graph__name" x="%s" y="12">y</text>', $w - 4, $axisY - 8, $axisX + 8);
        $axes[] = '<g class="sc-graph__ticks">'.implode('', $labels).'</g>';

        // Kurven, mit Lücken an Polstellen und außerhalb des Definitionsbereichs
        $placed = [];
        foreach ($g['functions'] as $n => $fn) {
            $expr = Expression::parse($fn['f']);
            $d = '';
            $pen = false;
            $prev = null;
            $visible = [];
            for ($i = 0; $i <= self::SAMPLES; ++$i) {
                $x = $x0 + ($x1 - $x0) * $i / self::SAMPLES;
                $y = $expr->evaluate($x);
                $jump = null !== $prev && abs($y - $prev) > 3 * ($y1 - $y0);
                if (is_nan($y) || $jump) {
                    $pen = false;
                    $prev = is_nan($y) ? null : $y;
                    if (is_nan($y)) {
                        continue;
                    }
                }
                $clamped = max($y0 - ($y1 - $y0), min($y1 + ($y1 - $y0), $y));
                $d .= ($pen ? 'L' : 'M').$sx($x).' '.$sy($clamped);
                $pen = true;
                $prev = $y;
                if ($y >= $y0 + 0.08 * ($y1 - $y0) && $y <= $y1 - 0.08 * ($y1 - $y0)) {
                    $visible[] = [$sx($x), $sy($y)];
                }
            }
            $out[] = \sprintf('<path class="sc-graph__fn sc-graph__fn--%d%s" d="%s"/>', $n % 3 + 1, $fn['dashed'] ? ' is-dashed' : '', $d);
            if (null !== $fn['label'] && [] !== $visible) {
                // Name an eine freie Stelle der Kurve: bevorzugt rechts, nicht auf einen anderen Namen
                $spot = $visible[(int) (0.92 * (\count($visible) - 1))];
                foreach ([0.92, 0.08, 0.75, 0.25, 0.6, 0.4] as $at) {
                    $candidate = $visible[(int) ($at * (\count($visible) - 1))];
                    if ([] === array_filter($placed, static fn (array $p): bool => hypot($p[0] - $candidate[0], $p[1] - $candidate[1]) < 36)) {
                        $spot = $candidate;
                        break;
                    }
                }
                $placed[] = $spot;
                $labelsOut[] = \sprintf('<text class="sc-graph__label sc-graph__label--%d" x="%s" y="%s">%s</text>', $n % 3 + 1, $spot[0] + 9, $spot[1] - 7, self::e($fn['label']));
            }
        }

        $out[] = '</g>';
        array_push($out, ...$axes, ...$labelsOut);

        foreach ($g['points'] as [$x, $y, $label]) {
            $out[] = \sprintf('<circle class="sc-graph__pt" cx="%s" cy="%s" r="4.5"/>', $sx($x), $sy($y));
            if (null !== $label) {
                $out[] = \sprintf('<text class="sc-graph__ptlabel" x="%s" y="%s">%s</text>', $sx($x) + 8, $sy($y) - 8, self::e($label));
            }
        }

        $title = 'Graph: '.implode(', ', array_map(static fn (array $f): string => ($f['label'] ?? 'y').' = '.$f['f'], $g['functions']));

        return \sprintf('<figure class="sc-graph"><svg viewBox="-24 -10 %d %d" role="img" aria-label="%s">%s</svg></figure>', $w + 40, $h + 30, self::e($title), implode('', $out));
    }

    private static function tickStep(float $span): float
    {
        foreach ([0.25, 0.5, 1, 2, 5, 10, 20, 50, 100] as $step) {
            if ($span / $step <= 10) {
                return $step;
            }
        }

        return 200;
    }

    private static function num(float $v): string
    {
        return str_replace(['.', '-'], [',', '−'], rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}

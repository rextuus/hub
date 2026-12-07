<?php

declare(strict_types=1);

namespace App\Tests\Tool\Shellcraft;

use App\Tool\Shellcraft\Content\ContentException;
use App\Tool\Shellcraft\Content\Markdown;
use App\Tool\Shellcraft\Math\Expression;
use App\Tool\Shellcraft\Math\Graph;
use App\Tool\Shellcraft\Math\NumberAnswer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MathTest extends TestCase
{
    /** @return iterable<string, array{string, float, float}> */
    public static function expressions(): iterable
    {
        yield 'Punkt vor Strich' => ['2 + 3 * 4', 0, 14];
        yield 'Minus vor Potenz' => ['-2^2', 0, -4];
        yield 'Klammer' => ['(-2)^2', 0, 4];
        yield 'Potenz rechts zuerst' => ['2^3^2', 0, 512];
        yield 'Dezimalkomma' => ['1,5 + 0.5', 0, 2];
        yield 'Bruch' => ['3/4', 0, 0.75];
        yield 'impliziter Malpunkt' => ['2x', 3, 6];
        yield 'Klammer mal Klammer' => ['(x-1)(x+1)', 3, 8];
        yield 'pi' => ['2pi', 0, 2 * M_PI];
        yield 'Unicode' => ['√16 · 2²', 0, 16];
        yield 'Wurzel ohne Klammer' => ['sqrt2', 0, M_SQRT2];
        yield 'e^3x' => ['e^3x', 1, M_E ** 3];
        yield 'e^-x' => ['e^-x', 1, 1 / M_E];
        yield 'ln' => ['ln(e^2)', 0, 2];
        yield 'dritte Wurzel negativ' => ['(-8)^(1/3)', 0, -2];
        yield 'sin' => ['sin(pi/2)', 0, 1];
    }

    #[DataProvider('expressions')]
    public function testExpressions(string $input, float $x, float $expected): void
    {
        self::assertEqualsWithDelta($expected, Expression::parse($input)->evaluate($x), 1e-9, $input);
    }

    public function testUndefinedAndInvalid(): void
    {
        self::assertNan(Expression::parse('1/x')->evaluate(0));
        self::assertNan(Expression::parse('sqrt(x)')->evaluate(-1));
        self::assertNan(Expression::parse('ln(x)')->evaluate(0));
        foreach (['', '2 +', '(1', 'foo', '2 ** 3 )', '$'] as $bad) {
            try {
                Expression::parse($bad);
                self::fail('sollte nicht lesbar sein: '.$bad);
            } catch (\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    /** @return iterable<string, array{list<string>, string, bool, 3?: float}> */
    public static function answers(): iterable
    {
        yield 'Zahl' => [['25'], '25', true];
        yield 'als Rechnung' => [['25'], '5^2', true];
        yield 'Bruch gleich Dezimal' => [['1/16'], '0,0625', true];
        yield 'falsch' => [['25'], '24', false];
        yield 'zwei Lösungen, andere Reihenfolge' => [['3', '-5'], 'x = -5; x = 3', true];
        yield 'Lösungsmenge' => [['3', '-5'], 'L = {-5; 3}', true];
        yield 'x₁ x₂' => [['3', '-5'], 'x₁ = 3 oder x₂ = -5', true];
        yield 'eine fehlt' => [['3', '-5'], '3', false];
        yield 'doppelt statt zwei' => [['3', '-5'], '3; 3', false];
        yield 'Term umgestellt' => [['3x^2 - 2'], "f'(x) = -2 + 3x²", true];
        yield 'Term ausmultipliziert' => [['6(2x + 1)^2'], '24x^2 + 24x + 6', true];
        yield 'Term falsch' => [['6(2x + 1)^2'], '3(2x+1)^2', false];
        yield 'Zahl statt Term' => [['2x'], '2', false];
        yield 'Term statt Zahl' => [['2'], '2x', false];
        yield 'Wurzelterm (nur x > 0 vergleichbar)' => [['1/(2sqrt(x))'], '0.5x^(-1/2)', true];
        yield 'gerundet mit Toleranz' => [['10ln(2)'], '6,93', true, 0.006];
        yield 'zu grob gerundet' => [['10ln(2)'], '6,9', false, 0.006];
        yield 'exakt statt gerundet' => [['10ln(2)'], 'ln(1024)', true, 0.006];
    }

    /** @param list<string> $expected */
    #[DataProvider('answers')]
    public function testNumberAnswers(array $expected, string $input, bool $ok, ?float $tolerance = null): void
    {
        self::assertSame($ok, NumberAnswer::matches($expected, $input, $tolerance), $input);
    }

    public function testUnreadableInputExplainsDecimalComma(): void
    {
        $error = null;
        self::assertNull(NumberAnswer::read('2, -3', $error));
        self::assertStringContainsString(';', (string) $error);
        self::assertNull(NumberAnswer::read('   ', $error));
    }

    public function testMarkdownMath(): void
    {
        self::assertStringContainsString('<span class="sc-math" data-tex="x^2">', Markdown::inline('Es gilt $x^2$ immer'));
        self::assertStringContainsString('class="sc-nobr"', Markdown::inline('am Ende $x$.'));
        self::assertStringNotContainsString('sc-math', Markdown::inline('echo $HOME und $PATH'), 'Shell-Variablen bleiben Text');
        self::assertStringNotContainsString('sc-math', Markdown::inline('5 $ und 10 $'));
        self::assertStringNotContainsString('sc-math', Markdown::inline('`$x$` ist Code'));
        self::assertSame('a $ b', Markdown::inline('a \$ b'));
        self::assertStringContainsString('sc-math--block', Markdown::toHtml("\$\$\n\\int_0^1 x\\,dx\n\$\$"));
    }

    public function testGraphSvg(): void
    {
        $graph = Graph::normalize(['x' => [-2, 2], 'y' => [-1, 4], 'functions' => [['f' => 'x^2', 'label' => 'f'], '1/x'], 'points' => [[1, 1, 'P']], 'area' => ['f' => 1, 'from' => 0, 'to' => 1]], 'test');
        $svg = Graph::svg($graph);
        self::assertStringContainsString('<svg', $svg);
        self::assertSame(2, substr_count($svg, 'class="sc-graph__fn '));
        self::assertStringContainsString('sc-graph__area', $svg);
        self::assertStringContainsString('>P</text>', $svg);
        // Polstelle bei 0: die Kurve 1/x wird unterbrochen (mindestens zwei M-Befehle)
        preg_match('/sc-graph__fn--2" d="([^"]+)"/', $svg, $m);
        self::assertGreaterThanOrEqual(2, substr_count($m[1], 'M'));

        $this->expectException(ContentException::class);
        Graph::normalize(['functions' => ['2 +']], 'test');
    }
}

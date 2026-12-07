<?php

declare(strict_types=1);

namespace App\Tests\Tool\Shellcraft;

use App\Tool\Shellcraft\Checker\AnswerChecker;
use App\Tool\Shellcraft\Checker\ShellTokenizer;
use App\Tool\Shellcraft\Content\Step;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AnswerCheckerTest extends TestCase
{
    public function testTokenizerHandlesQuotesEscapesAndOperators(): void
    {
        $tokens = ShellTokenizer::tokenize("grep -rn \"DATABASE URL\" 'a b' c\\ d|wc -l 2>&1 >>log&&echo ok");
        self::assertSame(
            ['grep', '-rn', 'DATABASE URL', 'a b', 'c d', '|', 'wc', '-l', '2>&1', '>>', 'log', '&&', 'echo', 'ok'],
            array_column($tokens, 'value'),
        );
        self::assertTrue($tokens[5]['op']);
        self::assertFalse($tokens[2]['op']);
        self::assertSame([['value' => '|', 'op' => false]], ShellTokenizer::tokenize("'|'"), 'ein Pipe-Zeichen in Anführungszeichen ist kein Operator');
    }

    public function testClozeAcceptsFormsIgnoringCaseSpaceAndPunctuation(): void
    {
        $step = new Step(Step::CLOZE, 'words.test', 'words.test.x', text: 'Er hat sie ___.', answers: ['diffamiert', 'verleumdet']);
        $checker = new AnswerChecker();
        self::assertTrue($checker->check($step, 'diffamiert'));
        self::assertTrue($checker->check($step, '  Diffamiert. '));
        self::assertTrue($checker->check($step, '„verleumdet“'));
        self::assertFalse($checker->check($step, 'diffamieren'), 'falsche Form');
        self::assertFalse($checker->check($step, 'diffamiert worden'));
        self::assertSame(['Er hat sie ', '.'], $step->gapParts());
    }

    public function testWriteNeedsTheWordAndAWholeSentence(): void
    {
        $step = new Step(Step::WRITE, 'words.test', 'words.test.y', text: 'Antworte.', stems: ['diffamier'], minWords: 5);
        $checker = new AnswerChecker();
        self::assertTrue($checker->check($step, 'Wer mich diffamiert, hat Angst vor mir.'));
        self::assertTrue($checker->check($step, 'Diese DIFFAMIERUNGSKAMPAGNE lässt mich völlig kalt.'), 'Groß/klein und Zusammensetzungen');
        self::assertFalse($checker->check($step, 'diffamieren ist doof'), 'zu kurz');
        self::assertFalse($checker->check($step, 'Wer mich schlechtmacht, hat Angst vor mir.'), 'Wort fehlt');
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function tokenCases(): iterable
    {
        yield 'gleich' => ['grep -rn X config/', 'grep -rn X config/', true];
        yield 'Schalter getrennt' => ['grep -rn X config/', 'grep -r -n X config/', true];
        yield 'Schalter vertauscht' => ['grep -rn X config/', 'grep -nr X config', true];
        yield 'Anführungszeichen' => ['grep -rn X config/', 'grep -rn "X" config/', true];
        yield 'Leerzeichen' => ['grep -rn X config/', '  grep   -rn X    config/ ', true];
        yield 'Schalter fehlt' => ['grep -rn X config/', 'grep -r X config/', false];
        yield 'Schalter zu viel' => ['grep -rn X config/', 'grep -rni X config/', false];
        yield 'Argumente vertauscht' => ['grep -rn X config/', 'grep -rn config/ X', false];
        yield 'anderer Befehl' => ['grep -rn X config/', 'egrep -rn X config/', false];
        yield 'Pipe ohne Leerzeichen' => ['docker ps | grep hub', 'docker ps|grep hub', true];
        yield 'Pipe fehlt' => ['docker ps | grep hub', 'docker ps grep hub', false];
        yield 'lange Option mit =' => ['ls --sort=size', 'ls --sort size', true];
        yield 'Zahl ist kein Schalter' => ['head -5 log', 'head -5 log', true];
        yield 'Redirect' => ['echo hi > out.txt', 'echo hi >out.txt', true];
        yield 'Redirect anders' => ['echo hi > out.txt', 'echo hi >> out.txt', false];
    }

    #[DataProvider('tokenCases')]
    public function testTokensRule(string $expected, string $input, bool $ok): void
    {
        self::assertSame($ok, (new AnswerChecker())->matches([['tokens' => $expected]], $input));
    }

    public function testOtherRules(): void
    {
        $checker = new AnswerChecker();
        self::assertTrue($checker->matches([['exact' => 'cd ..']], ' cd   .. '));
        self::assertFalse($checker->matches([['exact' => 'cd ..']], 'cd ../'));
        self::assertTrue($checker->matches([['regex' => '^ls( -[a-z]+)*$']], 'ls -l -a'));
        self::assertFalse($checker->matches([['regex' => '^ls$']], 'lsblk'));
        self::assertTrue($checker->matches([['contains' => '8080:80', 'not_contains' => '80:8080']], "ports:\n  - \"8080:80\""));
        self::assertFalse($checker->matches([['contains' => '8080:80', 'not_contains' => '80:8080']], "ports:\n  - 8080:80\n  - 80:8080"));
        self::assertTrue($checker->matches([['contains' => ['a', 'b']]], 'b a'));
        self::assertTrue($checker->matches([['tokens' => ['grep', '-i', 'a b']]], "grep -i 'a b'"));
        self::assertTrue($checker->matches([['exact' => 'nein'], ['exact' => 'ja']], 'ja'), 'eine Alternative reicht');
    }

    public function testChoice(): void
    {
        $checker = new AnswerChecker();
        $single = new Step(Step::CHOICE, 'x.y', 'x.y.q', options: ['a', 'b', 'c'], answers: ['b']);
        self::assertTrue($checker->check($single, 'b'));
        self::assertFalse($checker->check($single, 'a'));

        $multi = new Step(Step::CHOICE, 'x.y', 'x.y.m', options: ['a', 'b', 'c'], answers: ['a', 'c']);
        self::assertTrue($checker->check($multi, ['c', 'a']));
        self::assertFalse($checker->check($multi, ['a']));
        self::assertFalse($checker->check($multi, ['a', 'b', 'c']));
    }
}

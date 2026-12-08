<?php

declare(strict_types=1);

namespace App\Tests\Tool\Shellcraft;

use App\Tool\Shellcraft\Content\ContentException;
use App\Tool\Shellcraft\Content\ContentValidator;
use App\Tool\Shellcraft\Content\LessonParser;
use App\Tool\Shellcraft\Content\Markdown;
use App\Tool\Shellcraft\Service\Leveling;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Die echten Inhalte sind gültig (wie `app:shellcraft:validate`), kaputte Dateien werden erkannt. */
final class ContentTest extends KernelTestCase
{
    public function testRealContentIsValid(): void
    {
        $result = self::getContainer()->get(ContentValidator::class)->validate();
        self::assertSame([], $result['errors']);
        self::assertGreaterThan(0, $result['lessons']);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function brokenLessons(): iterable
    {
        $ok = self::lesson();
        yield 'falsche id' => [['id' => 'shell.anders'] + $ok, 'id muss „shell.test“'];
        yield 'drei Stufen' => [['levels' => ['a', 'b', 'c']] + $ok, 'genau 4'];
        yield 'unbekannter Schlüssel' => [['titel' => 'x'] + $ok, 'unbekannte Schlüssel titel'];
        yield 'unbekannter Typ' => [['steps' => [['type' => 'quiz']]] + $ok, 'type muss'];
        yield 'Antwort nicht in Optionen' => [['steps' => [['type' => 'choice', 'id' => 'q', 'question' => '?', 'options' => ['a', 'b'], 'answer' => 'c']]] + $ok, 'steht nicht in options'];
        yield 'doppelte id' => [['steps' => [
            ['type' => 'command', 'id' => 'q', 'task' => 't', 'accept' => ['ls'], 'solution' => 'ls'],
            ['type' => 'command', 'id' => 'q', 'task' => 't', 'accept' => ['ls'], 'solution' => 'ls'],
        ]] + $ok, 'doppelte id'];
        yield 'kaputte regex' => [['steps' => [['type' => 'command', 'id' => 'q', 'task' => 't', 'accept' => [['regex' => '(']], 'solution' => 'x']]] + $ok, 'kompilieren'];
        yield 'ungültige id' => [['steps' => [['type' => 'command', 'id' => 'Q_1', 'task' => 't', 'accept' => ['ls'], 'solution' => 'ls']]] + $ok, 'darf nur'];
        yield 'Lösung fehlt' => [['steps' => [['type' => 'command', 'id' => 'q', 'task' => 't', 'accept' => ['ls']]]] + $ok, 'solution fehlt'];
        // Bereich „Wissen“
        $flow = ['type' => 'flow', 'actors' => ['A', 'B'], 'messages' => [['A', 'B', 'hallo']]];
        yield 'flow: unbekannter Akteur' => [['steps' => [['messages' => [['A', 'C', 'x']]] + $flow]] + $ok, 'müssen in actors stehen'];
        yield 'flow: an sich selbst' => [['steps' => [['messages' => [['A', 'A', 'x']]] + $flow]] + $ok, 'verschieden'];
        yield 'flow: id ohne ask' => [['steps' => [['id' => 'f'] + $flow]] + $ok, 'nur zusammen mit ask'];
        yield 'flow: ask hinter dem Ende' => [['steps' => [['id' => 'f', 'ask' => ['at' => 2, 'options' => ['a', 'b'], 'answer' => 'a']] + $flow]] + $ok, 'Nummer der gesuchten Nachricht'];
        yield 'order: zu kurz' => [['steps' => [['type' => 'order', 'id' => 'o', 'items' => ['a', 'b']]]] + $ok, '3 bis 8'];
        yield 'match: doppelt' => [['steps' => [['type' => 'match', 'id' => 'm', 'pairs' => [['a', 'x'], ['b', 'x']]]]] + $ok, 'doppelte'];
        yield 'spot: Zeile gibt es nicht' => [['steps' => [['type' => 'spot', 'id' => 's', 'code' => "a\nb", 'answer' => 3]]] + $ok, '1–2'];
        // Bereiche „Sprache“ und „Natur“
        $cloze = ['type' => 'cloze', 'id' => 'c', 'options' => ['a', 'b'], 'answer' => 'a'];
        yield 'cloze: keine Lücke' => [['steps' => [['text' => 'Ohne Lücke.'] + $cloze]] + $ok, 'genau eine Lücke'];
        yield 'cloze: zwei Lücken' => [['steps' => [['text' => '___ und ___'] + $cloze]] + $ok, 'genau eine Lücke'];
        yield 'cloze: Lösung nicht in options' => [['steps' => [['text' => 'Ein ___ Satz.', 'answer' => 'c'] + $cloze]] + $ok, 'steht nicht in options'];
        yield 'anim: unbekannt' => [['steps' => [['type' => 'explain', 'body' => 'x', 'anim' => 'feuerwerk']]] + $ok, 'anim „feuerwerk“ gibt es nicht'];
        yield 'spot: unbekannte Sprache' => [['steps' => [['type' => 'spot', 'id' => 's', 'code' => 'a', 'answer' => 1, 'language' => 'cobol']]] + $ok, 'language muss'];
    }

    #[DataProvider('brokenLessons')]
    public function testBrokenLessonsAreRejected(array $data, string $message): void
    {
        $this->expectException(ContentException::class);
        $this->expectExceptionMessage($message);
        (new LessonParser())->parse($data, '/x/shell/01-test.yaml', 'shell', 'test');
    }

    public function testValidLessonParses(): void
    {
        $lesson = (new LessonParser())->parse(self::lesson(), '/x/shell/01-test.yaml', 'shell', 'test');
        self::assertSame('shell.test', $lesson->id);
        self::assertSame('shell.test.ls', $lesson->exercises()[0]->id);
        self::assertSame('levels', $lesson->playSteps()[0]->type);
        self::assertCount(4, $lesson->levels);
    }

    public function testWissenTypesParse(): void
    {
        $lesson = (new LessonParser())->parse(['steps' => [
            ['type' => 'flow', 'actors' => ['A', 'B'], 'messages' => [['A', 'B', 'hin'], ['from' => 'B', 'to' => 'A', 'label' => 'zurück', 'note' => 'n']]],
            ['type' => 'flow', 'id' => 'f', 'actors' => ['A', 'B'], 'messages' => [['A', 'B', 'hin'], ['B', 'A', 'zurück']], 'ask' => ['at' => 2, 'options' => ['zurück', 'nichts'], 'answer' => 'zurück']],
            ['type' => 'order', 'id' => 'o', 'items' => ['eins', 'zwei', 'drei']],
            ['type' => 'match', 'id' => 'm', 'pairs' => [['a', 'x'], ['b', 'y']]],
            ['type' => 'spot', 'id' => 's', 'code' => "a\nb\n", 'answer' => 2],
        ]] + self::lesson(), '/x/shell/01-test.yaml', 'shell', 'test');

        [$explain, $ask, $order, $match, $spot] = $lesson->steps;
        self::assertFalse($explain->isExercise());
        self::assertSame(['from' => 1, 'to' => 0, 'label' => 'zurück', 'note' => 'n'], $explain->messages[1]);
        self::assertTrue($ask->isExercise() && $ask->isChoice());
        self::assertSame(1, $ask->askAt);
        self::assertSame('Was passiert als Nächstes?', $ask->question);
        self::assertSame(['eins', 'zwei', 'drei'], $order->items);
        self::assertSame([['a', 'x'], ['b', 'y']], $match->pairs);
        self::assertSame(['2'], $spot->answers);
        self::assertSame(['a', 'b'], $spot->codeLines());
        self::assertCount(4, $lesson->exercises());

        $checker = new \App\Tool\Shellcraft\Checker\AnswerChecker();
        self::assertTrue($checker->check($order, ['0', '1', '2']));
        self::assertFalse($checker->check($order, ['1', '0', '2']));
        self::assertTrue($checker->check($match, [0 => 0, 1 => 1]));
        self::assertFalse($checker->check($match, [0 => 1, 1 => 0]));
        self::assertFalse($checker->check($match, [0 => 0]));
        self::assertTrue($checker->check($spot, ['2']));
        self::assertFalse($checker->check($spot, ['1']));
    }

    public function testMarkdown(): void
    {
        $html = Markdown::toHtml("Hallo **Welt** mit `<b>code</b>` und *kursiv*.\n\n- eins\n- zwei\n\n```terminal\n$ ls\nbin\n```\n\n<script>alert(1)</script> [Link](https://example.com)");
        self::assertStringContainsString('<strong>Welt</strong>', $html);
        self::assertStringContainsString('<code>&lt;b&gt;code&lt;/b&gt;</code>', $html);
        self::assertStringContainsString('<em>kursiv</em>', $html);
        self::assertStringContainsString('<ul>', $html);
        self::assertStringContainsString('sc-term__prompt', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('href="https://example.com"', $html);
        self::assertStringNotContainsString('<em>', Markdown::inline('2 * 3 * 4'), 'freistehende Sternchen sind keine Betonung');
        self::assertStringNotContainsString('href', Markdown::inline('[x](javascript:alert(1))'));
    }

    public function testLeveling(): void
    {
        self::assertSame(1, Leveling::forXp(0)['level']);
        self::assertSame(1, Leveling::forXp(99)['level']);
        self::assertSame(2, Leveling::forXp(100)['level']);
        self::assertSame(3, Leveling::forXp(300)['level']);
        self::assertSame(50, Leveling::forXp(200)['percent']);
        self::assertSame('Root', Leveling::forXp(100000)['title']);
    }

    /** @return array<string, mixed> */
    private static function lesson(): array
    {
        return [
            'id' => 'shell.test',
            'title' => 'Test',
            'levels' => ['eins', 'zwei', 'drei', 'vier'],
            'steps' => [['type' => 'command', 'id' => 'ls', 'task' => 'Liste', 'accept' => ['ls'], 'solution' => 'ls']],
        ];
    }
}

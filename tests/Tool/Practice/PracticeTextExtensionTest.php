<?php

declare(strict_types=1);

namespace App\Tests\Tool\Practice;

use App\Tool\Practice\Twig\PracticeTextExtension;
use PHPUnit\Framework\TestCase;

final class PracticeTextExtensionTest extends TestCase
{
    public function testJoinsWrappedLinesKeepsParagraphsAndLists(): void
    {
        $text = "Am Samstag starte ich\nden Server neu.\n\nZwei Fragen:\n1. Wie lange?\n2. Wie viel <b>?\n- Punkt";
        self::assertSame(
            "<p>Am Samstag starte ich den Server neu.</p>\n<p>Zwei Fragen:<br>1. Wie lange?<br>2. Wie viel &lt;b&gt;?<br>- Punkt</p>",
            PracticeTextExtension::render($text),
        );
        self::assertSame('', PracticeTextExtension::render("  \n"));
    }
}

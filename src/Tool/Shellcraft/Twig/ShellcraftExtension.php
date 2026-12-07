<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Twig;

use App\Tool\Shellcraft\Content\Markdown;
use App\Tool\Shellcraft\Math\Graph;
use Twig\Attribute\AsTwigFunction;
use Twig\Attribute\AsTwigFilter;

/**
 * Markdown der Lerninhalte in Twig: `{{ text|sc_markdown }}` (Blöcke) und `{{ text|sc_inline }}` (eine Zeile),
 * Funktionsgraphen mit `{{ sc_graph(step.graph) }}`.
 */
final class ShellcraftExtension
{
    #[AsTwigFilter('sc_markdown', isSafe: ['html'])]
    public static function markdown(?string $text): string
    {
        return Markdown::toHtml((string) $text);
    }

    /** @param array<string, mixed>|null $graph */
    #[AsTwigFunction('sc_graph', isSafe: ['html'])]
    public static function graph(?array $graph): string
    {
        return null === $graph ? '' : Graph::svg($graph);
    }

    #[AsTwigFilter('sc_inline', isSafe: ['html'])]
    public static function inline(?string $text): string
    {
        return Markdown::inline((string) $text);
    }
}

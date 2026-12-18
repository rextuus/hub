<?php

declare(strict_types=1);

namespace App\Tool\Practice\Twig;

use Twig\Attribute\AsTwigFilter;

/**
 * Text eines Punkts (aus der YAML-Liste) als HTML: `{{ item.text|practice_text }}`. Einfache Zeilenumbrüche sind
 * nur Umbruch im Quelltext und werden zu Leerzeichen; eine Leerzeile beginnt einen neuen Absatz; Zeilen, die mit
 * „- “, „• “ oder „1. “ beginnen, bleiben eigene Zeilen (Aufzählungen).
 */
final class PracticeTextExtension
{
    private const string LIST_LINE = '/^\s*(?:[-•]|\d+[.)])\s/u';

    #[AsTwigFilter('practice_text', isSafe: ['html'])]
    public static function render(?string $text): string
    {
        $text = trim(str_replace("\r\n", "\n", (string) $text));
        if ('' === $text) {
            return '';
        }
        $paragraphs = [];
        foreach (preg_split('/\n\s*\n/', $text) ?: [] as $block) {
            $html = '';
            foreach (explode("\n", trim($block)) as $i => $line) {
                $escaped = htmlspecialchars(trim($line), \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
                if (0 === $i) {
                    $html = $escaped;
                } elseif (preg_match(self::LIST_LINE, $line)) {
                    $html .= '<br>'.$escaped;
                } else {
                    $html .= ' '.$escaped;
                }
            }
            $paragraphs[] = '<p>'.$html.'</p>';
        }

        return implode("\n", $paragraphs);
    }
}

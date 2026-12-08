<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Content;

/**
 * Kleines Markdown für die Lerninhalte – bewusst ohne Bibliothek und nur mit dem, was Lektionen brauchen:
 * Absätze, Überschriften (### …), Listen (- / 1.), Zitate (> …), Codeblöcke (```), `Code`, **fett**, *kursiv*
 * und Links [Text](https://…). Alles wird zuerst escaped; HTML im Inhalt erscheint als Text.
 *
 * Ein Codeblock mit Sprache `terminal` wird als Terminal gezeichnet: Zeilen mit `$ ` am Anfang sind Eingaben,
 * alle anderen Ausgabe.
 *
 * Formeln (Bereich Mathe) in LaTeX wie bei Pandoc: `$x^2$` im Text, `$$…$$` als eigener Block (auch über mehrere
 * Zeilen). Ein öffnendes `$` darf kein Leerzeichen hinter sich haben, ein schließendes keins vor sich und keine Ziffer
 * oder keinen Buchstaben dahinter – so bleiben `$HOME` oder „5 $ und 10 $“ Text; `\$` ist immer ein Dollarzeichen.
 * Gezeichnet wird im Browser mit KaTeX (shellcraft_math_controller.js); ohne JS steht der TeX-Text da.
 */
final class Markdown
{
    public static function toHtml(string $markdown): string
    {
        $lines = preg_split('/\R/', rtrim($markdown)) ?: [];
        $html = [];
        $paragraph = [];
        $list = null;
        $closeParagraph = static function () use (&$paragraph, &$html): void {
            if ([] !== $paragraph) {
                $html[] = '<p>'.self::inline(implode(' ', $paragraph)).'</p>';
                $paragraph = [];
            }
        };
        $item = null;
        // Ein Listenpunkt wird erst zusammengebaut, wenn er zu Ende ist – sonst ginge *kursiv über zwei
        // Quellzeilen* verloren.
        $closeItem = static function () use (&$item, &$html): void {
            if (null !== $item) {
                $html[] = '<li>'.self::inline($item).'</li>';
                $item = null;
            }
        };
        $closeList = static function () use (&$list, &$html, $closeItem): void {
            $closeItem();
            if (null !== $list) {
                $html[] = '</'.$list.'>';
                $list = null;
            }
        };

        for ($i = 0, $n = \count($lines); $i < $n; ++$i) {
            $line = $lines[$i];

            if (preg_match('/^```\s*([\w-]*)\s*$/', $line, $m)) {
                $closeParagraph();
                $closeList();
                $code = [];
                for (++$i; $i < $n && !preg_match('/^```\s*$/', $lines[$i]); ++$i) {
                    $code[] = $lines[$i];
                }
                $html[] = self::codeBlock($code, $m[1]);
                continue;
            }
            if (str_starts_with(trim($line), '$$')) {
                $closeParagraph();
                $closeList();
                $tex = substr(trim($line), 2);
                while (!str_ends_with(rtrim($tex), '$$') && $i + 1 < $n) {
                    $tex .= "\n".$lines[++$i];
                }
                $html[] = self::math(preg_replace('/\$\$\s*$/', '', $tex) ?? $tex, true);
                continue;
            }
            if ('' === trim($line)) {
                $closeParagraph();
                $closeList();
                continue;
            }
            if (preg_match('/^(#{2,4})\s+(.*)$/', $line, $m)) {
                $closeParagraph();
                $closeList();
                $level = min(4, \strlen($m[1]) + 1);
                $html[] = \sprintf('<h%d>%s</h%d>', $level, self::inline($m[2]), $level);
                continue;
            }
            if (preg_match('/^>\s?(.*)$/', $line, $m)) {
                $closeParagraph();
                $closeList();
                $html[] = '<blockquote>'.self::inline($m[1]).'</blockquote>';
                continue;
            }
            if (preg_match('/^\s*(?:([-*])|(\d+)\.)\s+(.*)$/', $line, $m)) {
                $closeParagraph();
                $type = '' !== $m[1] ? 'ul' : 'ol';
                if ($list !== $type) {
                    $closeList();
                    $html[] = '<'.$type.'>';
                    $list = $type;
                }
                $closeItem();
                $item = $m[3];
                continue;
            }
            if (null !== $item && preg_match('/^\s{2,}(\S.*)$/', $line, $m)) {
                // Fortsetzung des letzten Listenpunkts: erst sammeln, dann gemeinsam formatieren
                $item .= ' '.$m[1];
                continue;
            }
            $closeList();
            $paragraph[] = trim($line);
        }
        $closeParagraph();
        $closeList();

        return implode("\n", $html);
    }

    /** @param list<string> $code */
    private static function codeBlock(array $code, string $language): string
    {
        if ('terminal' !== $language) {
            return '<pre class="sc-code"><code>'.self::e(implode("\n", $code)).'</code></pre>';
        }
        $out = [];
        foreach ($code as $line) {
            $out[] = str_starts_with($line, '$ ')
                ? '<span class="sc-term__in"><span class="sc-term__prompt">$</span> '.self::e(substr($line, 2)).'</span>'
                : '<span class="sc-term__out">'.self::e($line).'</span>';
        }

        return '<div class="sc-term sc-term--static"><div class="sc-term__bar" aria-hidden="true"><i></i><i></i><i></i></div>'
            .'<pre class="sc-term__body">'.implode("\n", $out).'</pre></div>';
    }

    public static function inline(string $text): string
    {
        $codes = [];
        // Code und Formeln zuerst herausnehmen, damit darin nichts weiter formatiert wird
        $text = (string) preg_replace_callback('/`([^`]+)`|(?<![\\\\$])\$(?![\s$])((?:[^$\\\\]|\\\\.)+?)(?<![\s\\\\])\$(?![\w$])([.,;:!?]*)/u', static function (array $m) use (&$codes): string {
            // Satzzeichen direkt hinter einer Formel nicht allein in die nächste Zeile umbrechen lassen
            $codes[] = match (true) {
                '' !== $m[1] => '<code>'.self::e($m[1]).'</code>',
                '' !== ($m[3] ?? '') => '<span class="sc-nobr">'.self::math($m[2], false).self::e($m[3]).'</span>',
                default => self::math($m[2], false),
            };

            return "\x00".(\count($codes) - 1)."\x00";
        }, $text);
        $text = str_replace('\\$', '$', $text);

        $text = self::e($text);
        $text = (string) preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
        $text = (string) preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<em>$1</em>', $text);
        $text = (string) preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', static fn (array $m): string => \sprintf('<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', $m[2], $m[1]), $text);

        return (string) preg_replace_callback("/\x00(\\d+)\x00/", static fn (array $m): string => $codes[(int) $m[1]], $text);
    }

    /** Platzhalter für KaTeX: der TeX-Text bleibt als Rückfall lesbar. */
    private static function math(string $tex, bool $block): string
    {
        $tex = trim($tex);

        return $block
            ? '<div class="sc-math sc-math--block" data-tex="'.self::e($tex).'">'.self::e($tex).'</div>'
            : '<span class="sc-math" data-tex="'.self::e($tex).'">'.self::e($tex).'</span>';
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}

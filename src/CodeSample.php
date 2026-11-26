<?php

declare(strict_types=1);

namespace CodeSample;

use Tempest\Highlight\Highlighter;

/**
 * A code sample written in a Blade slot, highlighted by tempest/highlight: the view prints `$html` inside its own
 * `<code>`, and `$lines` gives a line-number gutter. The text inside that `<code>` is exactly the code, so a copy button
 * pointed at it copies the code.
 */
final readonly class CodeSample
{
    /** Characters tempest's parser reads as its own markup; swapped out before highlighting and back after. */
    private const array RESERVED = ['❶', '❷', '❸', '❹', '❿', '{', '}'];

    /** A private-use character that leads each swapped one, doubled where the code holds it already. */
    private const string LEAD = "\u{E000}";

    /** The first private-use character after LEAD, the code point the first swapped character takes. */
    private const int FIRST_SWAP = 0xE001;

    private function __construct(
        public string $html,
        public int $lines,
    ) {}

    /**
     * The code a Blade slot holds: the slot's echoes are escaped and it carries the view's indentation, which Blade
     * trimmed from its first line only. Both are undone before highlighting.
     *
     * @param  string  $language  a tempest/highlight language name: php, json, html, javascript, bash, …
     * @param  array<string, string>  $placeholders  a word in the code => the attribute name of the empty `<span>` that
     *                                               replaces it after highlighting, for a script to fill
     */
    public static function fromSlot(string $slot, string $language, array $placeholders = []): self
    {
        $code = self::dedent(html_entity_decode($slot, ENT_QUOTES | ENT_HTML5));
        $html = self::highlight($code, $language);

        foreach ($placeholders as $word => $attribute) {
            $html = str_replace($word, sprintf('<span %s></span>', htmlspecialchars($attribute, ENT_QUOTES | ENT_SUBSTITUTE)), $html);
        }

        return new self($html, substr_count($code, "\n") + 1);
    }

    /** The code without the view's indentation: the margin is the one the lines after the first share. */
    private static function dedent(string $code): string
    {
        [$first, $rest] = array_pad(explode("\n", str_replace(["\r\n", "\r"], "\n", $code), 2), 2, '');
        $lines = explode("\n", $rest);
        $indents = array_map(
            static fn (string $line): int => strlen($line) - strlen(ltrim($line)),
            array_filter($lines, static fn (string $line): bool => trim($line) !== ''),
        );
        $margin = $indents === [] ? 0 : min($indents);

        return rtrim(implode("\n", [$first, ...array_map(static fn (string $line): string => substr($line, $margin), $lines)]));
    }

    private static function highlight(string $code, string $language): string
    {
        $swap = [self::LEAD => str_repeat(self::LEAD, 2)];

        foreach (self::RESERVED as $i => $character) {
            $swap[$character] = sprintf('%s%s', self::LEAD, mb_chr(self::FIRST_SWAP + $i));
        }

        return strtr(new Highlighter()->parse(strtr($code, $swap), $language), array_flip($swap));
    }
}

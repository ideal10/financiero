<?php

declare(strict_types=1);

namespace App\Console\Rector\LegacyInterface;

use PhpParser\Token;

/**
 * A legacy page as text, with every PHP block masked out.
 *
 * Each `<?php ... ?>` / `<?= ... ?>` block becomes a marker ("\x1A3\x1A"),
 * so the rules can match the surrounding HTML with regular expressions
 * without ever matching inside PHP code, strings or heredocs. A rule finds
 * the blocks it cares about with blockPattern(), rewrites html(), and may
 * write new PHP into it as plain text. render() puts the masked blocks back.
 */
final class InlineHtmlTemplate
{
    private const MARK = "\x1A";

    /** @var array<int, string> */
    private array $blocks = [];

    private string $html = '';

    /**
     * @param  array<int, Token>  $tokens  Tokens of the whole file, without the trailing sentinel
     */
    public static function fromTokens(array $tokens): self
    {
        $template = new self();
        $block = null;
        foreach ($tokens as $token) {
            if ($block === null && $token->id === T_INLINE_HTML) {
                $template->html .= $token->text;

                continue;
            }

            $block = ($block ?? '').$token->text;
            if ($token->id === T_CLOSE_TAG) {
                $template->mask($block);
                $block = null;
            }
        }
        if ($block !== null) {
            $template->mask($block);
        }

        return $template;
    }

    public static function fromString(string $code): self
    {
        return self::fromTokens(Token::tokenize($code));
    }

    public function html(): string
    {
        return $this->html;
    }

    public function setHtml(string $html): void
    {
        $this->html = $html;
    }

    /**
     * A regex alternation matching the markers of the blocks whose code, without
     * the PHP tags, is a single statement matching $statementRegex. Never
     * matches when no block does. Meant to be embedded in a pattern using "~"
     * as delimiter.
     */
    public function blockPattern(string $statementRegex): string
    {
        $markers = array_map(
            static fn (int $index): string => preg_quote(self::MARK.$index.self::MARK, '~'),
            array_keys($this->blocksMatching($statementRegex)),
        );

        return $markers === [] ? '(?!)' : '(?:'.implode('|', $markers).')';
    }

    /**
     * The blocks whose code is a single statement matching $statementRegex,
     * with the regex matches, keyed by block index.
     *
     * @return array<int, array<int|string, string>>
     */
    public function blocksMatching(string $statementRegex): array
    {
        $found = [];
        foreach ($this->blocks as $index => $code) {
            if (preg_match('~^<\?(?:php\b|=)\s*'.$statementRegex.'\s*;?\s*(?:\?>\s*)?$~is', $code, $matches) === 1) {
                $found[$index] = $matches;
            }
        }

        return $found;
    }

    /**
     * Whether a PHP block between the two offsets of html() contains $needle.
     */
    public function hasBlockContaining(string $needle, int $from, int $to): bool
    {
        preg_match_all('~'.self::MARK.'(\d+)'.self::MARK.'~', substr($this->html, $from, $to - $from), $matches);
        foreach ($matches[1] as $index) {
            if (stripos($this->blocks[(int) $index], $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether $needle appears anywhere in the file, PHP blocks included.
     */
    public function contains(string $needle): bool
    {
        return str_contains($this->render(), $needle);
    }

    public function render(): string
    {
        return preg_replace_callback(
            '~'.self::MARK.'(\d+)'.self::MARK.'~',
            fn (array $matches): string => $this->blocks[(int) $matches[1]],
            $this->html,
        );
    }

    private function mask(string $code): void
    {
        // The newline a closing tag swallows stays in the HTML, so "^" still
        // matches at the start of the next line.
        $newline = preg_match('~\?>(\r?\n)$~', $code, $matches) === 1 ? $matches[1] : '';
        $this->blocks[] = substr($code, 0, strlen($code) - strlen($newline));
        $this->html .= self::MARK.(count($this->blocks) - 1).self::MARK.$newline;
    }
}

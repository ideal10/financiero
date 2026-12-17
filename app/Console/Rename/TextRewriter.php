<?php

declare(strict_types=1);

namespace App\Console\Rename;

/**
 * Replaces whole names in text: a FQCN, namespace or path is replaced only
 * when it is not part of a longer one (`App\Budget\Rp` is left alone inside
 * `App\Budget\RpCertificate` and inside `App\Budget\Rp\Other` unless that one
 * is mapped too). Each whole name in the text is looked up once, so a
 * replacement is never replaced again.
 */
final class TextRewriter
{
    /**
     * A whole name: words joined by `\`, `\\` or `/`, with an optional `.php`,
     * not preceded by a word (or a word and a separator) and not followed by
     * one (or a separator and one).
     */
    private const string NAME = '~(?<!\w)(?<!\w\\\\)(?<!\w/)\w+(?:(?:\\\\{1,2}|/)\w+)*(?:\.php)?(?!\w)(?![\\\\/]\w)~';

    /**
     * @param  array<string, string>  $replacements  literal => replacement
     */
    public function __construct(private readonly array $replacements)
    {
    }

    public function rewrite(string $text): string
    {
        if ($this->replacements === []) {
            return $text;
        }

        return (string) preg_replace_callback(self::NAME, function (array $match): string {
            if (isset($this->replacements[$match[0]])) {
                return $this->replacements[$match[0]];
            }
            if (str_ends_with($match[0], '.php') && isset($this->replacements[substr($match[0], 0, -4)])) {
                return $this->replacements[substr($match[0], 0, -4)].'.php';
            }

            return $match[0];
        }, $text);
    }
}

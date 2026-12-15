<?php

declare(strict_types=1);

namespace App\Help;

/**
 * Help articles link to financiero screens by path ("/inve-buscabodegas"),
 * so they work on every client. These paths are made absolute against the
 * client's own financiero address, which may live under a subfolder.
 */
final class ArticleLinks
{
    /**
     * @param  string  $appUrl  financiero's base address (the URL constant)
     */
    public static function absolute(string $html, string $appUrl): string
    {
        $appUrl = rtrim($appUrl, '/');

        return (string) preg_replace_callback(
            '~\bhref="(/(?!/)[^"]*)"~',
            static fn (array $match): string => 'href="' . $appUrl . $match[1] . '"',
            $html
        );
    }
}

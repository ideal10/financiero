<?php

declare(strict_types=1);

namespace App\Home\Publications;

use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Renders the entities' publications, written in Markdown with the same
 * editor as ideal-10.com's panel, to HTML the way that site does: raw HTML
 * in the text is stripped and javascript:/data: links are dropped, so what
 * staff write can't inject markup into the pages that show it.
 */
final class MarkdownRenderer
{
    private GithubFlavoredMarkdownConverter $converter;

    public function __construct()
    {
        $this->converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function render(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        return trim((string) $this->converter->convert($markdown));
    }
}

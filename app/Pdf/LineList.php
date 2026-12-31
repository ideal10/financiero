<?php

declare(strict_types=1);

namespace App\Pdf;

/** The items someone wrote or pasted one per line, for a document that numbers them itself. */
final class LineList
{
    /**
     * Without the blank lines and without the number, dash or bullet each came with.
     *
     * @return list<string>
     */
    public static function from(string $text): array
    {
        $lines = array_map(static fn (string $line): string => trim((string) preg_replace('/^\s*(?:\d+\s*[.)-]+|[-*•])\s+/u', '', $line)), preg_split('/\R/u', $text) ?: []);

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }
}

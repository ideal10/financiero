<?php

declare(strict_types=1);

namespace App\Search;

/** Whether a text has every word looked for, in any order, without case or accents. */
final class TextMatch
{
    public static function allWords(string $search, string $text): bool
    {
        $text = self::normalize($text);

        return array_all(preg_split('/\s+/', self::normalize($search), -1, PREG_SPLIT_NO_EMPTY) ?: [], static fn (string $word): bool => str_contains($text, $word));
    }

    private static function normalize(string $text): string
    {
        return strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    }
}

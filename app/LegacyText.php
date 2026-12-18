<?php

declare(strict_types=1);

namespace App;

/**
 * The text cleaning legacy controllers applied to what users typed before
 * saving it: strClean() and replaceChar() of Librerias/core/Helpers.php, for
 * new code that must store the same text the legacy screen stored.
 *
 *     LegacyText::withoutAccents(LegacyText::clean(strtoupper($name)));
 */
final class LegacyText
{
    /** What strClean() removed, in its order (str_ireplace, so case-insensitive). */
    private const array REMOVED = [
        '<script>', '</script>', '<script src>', '<script type=>', 'SELECT * FROM', 'DELETE FROM', 'INSERT INTO',
        'SELECT COUNT(*) FROM', 'DROP TABLE', "OR '1'='1", 'OR "1"="1"', 'OR ´1´=´1´', 'is NULL; --', 'LIKE \'',
        'LIKE "', 'LIKE ´', "OR 'a'='a", 'OR "a"="a', 'OR ´a´=´a', '--', '´', "'", '^', '[', ']', '==', '#', '°',
    ];

    /** What replaceChar() replaced, and with what. */
    private const array ACCENTS = [
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ª' => 'a',
        'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I', 'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O', 'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'Ñ' => 'N', 'ñ' => 'n', 'Ç' => 'C', 'ç' => 'c', ',' => '', ';' => '',
    ];

    /**
     * strClean(): whitespace runs become one space, the ends are trimmed,
     * backslashes are stripped and a fixed list of SQL and script fragments
     * (and quotes, #, °, [, ]) is removed.
     */
    public static function clean(string $text): string
    {
        $text = stripslashes(trim((string) preg_replace(['/\s+/', '/^\s|\s$/'], [' ', ''], $text)));
        foreach (self::REMOVED as $fragment) {
            $text = str_ireplace($fragment, '', $text);
        }

        return $text;
    }

    /**
     * replaceChar(): accented vowels, ñ and ç lose their marks; commas and
     * semicolons are removed.
     */
    public static function withoutAccents(string $text): string
    {
        return strtr($text, self::ACCENTS);
    }
}

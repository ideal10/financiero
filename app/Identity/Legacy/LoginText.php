<?php

declare(strict_types=1);

namespace App\Identity\Legacy;

/**
 * The cleaning the password login gives the username and the password before
 * comparing them: the body of strClean() of Librerias/core/Helpers.php, which
 * calls it. Stored passwords were saved through it too, so whoever checks one
 * must clean what was typed the same way. funcionesSP.inc.php has another
 * strClean(), which keeps the quotes.
 */
final class LoginText
{
    /** Removed in this order: each one looks at what the earlier ones left. */
    private const array REMOVED = [
        '<script>',
        '</script>',
        '<script src>',
        '<script type=>',
        'SELECT * FROM',
        'DELETE FROM',
        'INSERT INTO',
        'SELECT COUNT(*) FROM',
        'DROP TABLE',
        "OR '1'='1",
        'OR "1"="1"',
        'OR ´1´=´1´',
        'is NULL; --',
        'is NULL; --',
        "LIKE '",
        'LIKE "',
        'LIKE ´',
        "OR 'a'='a",
        'OR "a"="a',
        'OR ´a´=´a',
        'OR ´a´=´a',
        '--',
        '´',
        "'",
        '^',
        '[',
        ']',
        '==',
        '#',
        '°',
    ];

    public static function clean(string $text): string
    {
        $text = (string) preg_replace(['/\s+/', '/^\s|\s$/'], [' ', ''], $text);

        return str_ireplace(self::REMOVED, '', stripslashes(trim($text)));
    }
}

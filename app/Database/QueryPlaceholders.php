<?php

declare(strict_types=1);

namespace App\Database;

/**
 * Counts the parameters of an SQL statement the way PDO binds them: `?`
 * markers and `:name` markers, ignoring any that sit inside a quoted string,
 * a quoted identifier or a comment.
 *
 *     QueryPlaceholders::count('SELECT * FROM t WHERE a = ? AND b = :b'); // 2
 *     QueryPlaceholders::count("ALTER TABLE t COMMENT 'why?'");             // 0
 */
final class QueryPlaceholders
{
    /**
     * Matches, left to right, either a piece of SQL whose `?` are not
     * markers (a quoted string, a quoted identifier, a comment) or a `?`
     * marker, so a replacement callback can keep the first kind as is.
     */
    public const string QUOTED_OR_MARKER = "/'(?:[^'\\\\]|\\\\.|'')*'|\"(?:[^\"\\\\]|\\\\.|\"\")*\"|`[^`]*`|\\/\\*.*?\\*\\/|(?:--\\s|#)[^\\n]*|\\?/s";

    public static function count(string $sql): int
    {
        $unquoted = preg_replace(
            [
                "/'(?:[^'\\\\]|\\\\.|'')*'/s",     // 'string'
                '/"(?:[^"\\\\]|\\\\.|"")*"/s',     // "string"
                '/`[^`]*`/',                       // `identifier`
                '/\/\*.*?\*\//s',                  // /* comment */
                '/(?:--\s|#)[^\n]*/',              // -- comment, # comment
            ],
            ' ',
            $sql,
        ) ?? $sql;

        $positional = substr_count($unquoted, '?');
        $named = preg_match_all('/(?<![:\w]):[A-Za-z_]\w*/', $unquoted);

        return $positional + (int) $named;
    }
}

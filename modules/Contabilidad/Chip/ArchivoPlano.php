<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

/**
 * The lines of an uploaded text file, as the legacy screens read them with
 * fgets(): each one keeps its line ending, which counts when the last column
 * is cut by position.
 *
 * Deliberate difference: a line that is not UTF-8 is read as Windows-1252,
 * what Excel writes in a Spanish Windows. The legacy screens sent its bytes
 * to a UTF-8 connection and every accented letter was stored as "?".
 */
final class ArchivoPlano
{
    /**
     * @return list<string>
     */
    public static function lines(string $contents): array
    {
        $lines = [];
        foreach (preg_split('/(?<=\n)/', $contents, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            $lines[] = mb_check_encoding($line, 'UTF-8') ? $line : mb_convert_encoding($line, 'UTF-8', 'Windows-1252');
        }

        return $lines;
    }
}

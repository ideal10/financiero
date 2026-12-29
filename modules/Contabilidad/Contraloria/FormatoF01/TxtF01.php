<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\FormatoF01;

use App\LegacyNumber;

/**
 * The file of the F01, byte for byte what the legacy page wrote: only the
 * 6-digit accounts, semicolons, CR LF, no header, whole pesos, and the full
 * account name (commas and all):
 *
 *     current:      code;name;opening;debits;credits;closing;0
 *     non current:  code;name;opening;debits;credits;0;closing;
 *
 * With the CHIP sign rules, the opening and closing balances of classes 2, 3
 * and 4 change sign (debits and credits do not).
 *
 * Deliberate difference: the legacy page had lost the year by then and named
 * it FORMATO__F01_AGR.csv.
 */
final class TxtF01
{
    public static function fileName(FiltrosF01 $filters): string
    {
        return "FORMATO_{$filters->year()}_F01_AGR.csv";
    }

    /**
     * @param  list<FilaClasificacion>  $rows
     */
    public static function build(array $rows, bool $chipSigns): string
    {
        $content = '';
        foreach ($rows as $row) {
            if (! $row->isDetail()) {
                continue;
            }
            $opening = $row->opening;
            $closing = LegacyNumber::of($row->opening) + LegacyNumber::of($row->debits) - LegacyNumber::of($row->credits);
            if ($chipSigns && in_array(substr($row->code, 0, 1), ['2', '3', '4'], true)) {
                $opening = LegacyNumber::of($opening) * (-1);
                $closing = $closing * (-1);
            }
            $start = "{$row->code};{$row->name};".round(LegacyNumber::of($opening)).';'.round(LegacyNumber::of($row->debits)).';'.round(LegacyNumber::of($row->credits));
            $content .= $row->isNonCurrent()
                ? $start.';0;'.round($closing).";\r\n"
                : $start.';'.round($closing).";0\r\n";
        }

        return $content;
    }
}

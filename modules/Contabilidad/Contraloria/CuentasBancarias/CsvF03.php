<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\CuentasBancarias;

/**
 * The F03 file ("Exportar txt"), byte for byte what the legacy screen's script
 * built: UTF-8 without BOM, the eight columns joined by commas with nothing
 * quoted, LF between rows and none at the end, no header, numbers as
 * JavaScript writes them.
 *
 * Deliberate difference: the legacy data: link cut the file at the first "#".
 */
final class CsvF03
{
    public static function fileName(FiltrosF03 $filters): string
    {
        return 'formato_'.substr($filters->dateTo, 0, 4).substr($filters->dateTo, 5, 2).'_f03_agr.csv';
    }

    /**
     * @param  list<CuentaBancariaF03>  $rows
     */
    public static function build(array $rows): string
    {
        return implode("\n", array_map(
            static fn (CuentaBancariaF03 $row): string => implode(',', array_map(
                static fn (string|float $cell): string => is_float($cell) ? self::number($cell) : $cell,
                $row->cells(),
            )),
            $rows,
        ));
    }

    /** As JavaScript writes a number: 5, 1234.5, -0.1, never -0 nor an exponent. */
    private static function number(float $value): string
    {
        if ($value == 0) {
            return '0';
        }
        $text = (string) json_encode($value);

        return str_contains($text, 'e') ? number_format($value, 0, '', '') : (string) preg_replace('/\.0$/', '', $text);
    }
}

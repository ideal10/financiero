<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

/**
 * The listings of the lines of a format: the PDF of pdfreporegresos.php and
 * the CSV files of the screens. The legacy CSV had its values under the wrong
 * headings.
 */
final class ListadoEgresos
{
    public const array PDF_COLUMNS = [
        ['label' => 'ITEM', 'width' => 12.0, 'align' => 'C'],
        ['label' => 'EGRE', 'width' => 16.0, 'align' => 'C'],
        ['label' => 'ORD PAGO', 'width' => 20.0, 'align' => 'C'],
        ['label' => 'TERCERO'],
        ['label' => 'FECHA', 'width' => 20.0, 'align' => 'C'],
        ['label' => 'VALOR', 'width' => 30.0, 'align' => 'R'],
        ['label' => 'CONCEPTO', 'width' => 50.0],
        ['label' => 'ESTADO', 'width' => 16.0, 'align' => 'C'],
    ];

    private const array CSV_COLUMNS = [
        'concepto' => 'CONCEPTO', 'egreso' => 'EGRESO', 'tipo' => 'TIPO', 'orden' => 'ORDEN', 'tercero' => 'DOC TERCERO', 'nombre' => 'TERCERO',
        'fecha' => 'FECHA', 'valor' => 'VALOR', 'retefte' => 'RETENCION EN LA FUENTE', 'reteiva' => 'RETE IVA', 'descripcion' => 'DESCRIPCION', 'estado' => 'ESTADO',
    ];

    /**
     * As in the legacy PDF, the description is cut at 25 characters.
     *
     * @param  list<FilaExogena>  $rows
     * @param  array<string, string>  $names  document => name
     * @return list<list<string>>
     */
    public static function pdfRows(array $rows, array $names): array
    {
        $lines = [];
        foreach ($rows as $i => $row) {
            $lines[] = [
                (string) ($i + 1),
                (string) $row->egreso,
                (string) $row->orden,
                mb_substr($names[$row->tercero] ?? '', 0, 60),
                $row->fecha,
                number_format($row->valor, 2, ',', '.'),
                mb_substr($row->detalle, 0, 25),
                $row->fuente,
            ];
        }

        return $lines;
    }

    /**
     * The lines as the screen shows them.
     *
     * @param  list<FilaExogena>  $rows  as generated
     * @param  array<string, string>  $names  document => name
     */
    public static function csv(array $rows, array $names): string
    {
        return self::toCsv(self::CSV_COLUMNS, array_map(static function (FilaExogena $row) use ($names): array {
            $shown = $row->toArray($names[$row->tercero] ?? '');
            foreach (['valor', 'retefte', 'reteiva'] as $column) {
                $shown[$column] = number_format((float) $shown[$column], 2, '.', '');
            }

            return array_map(static fn (string $column): string => (string) $shown[$column], array_keys(self::CSV_COLUMNS));
        }, $rows));
    }

    /**
     * The saved documents of a search screen.
     *
     * @param  list<DocumentoExogena>  $documents
     */
    public static function documentsCsv(array $documents): string
    {
        return self::toCsv(
            ['CONSECUTIVO', 'CONCEPTO', 'FECHA', 'VIGENCIA', 'ESTADO'],
            array_map(static fn (DocumentoExogena $document): array => [(string) $document->id, $document->descripcion, $document->fecha, $document->vigencia, $document->estado], $documents),
        );
    }

    /**
     * With a byte order mark, for Excel to read the accents.
     *
     * @param  array<array-key, string>  $header
     * @param  list<list<string>>  $lines
     */
    private static function toCsv(array $header, array $lines): string
    {
        $stream = fopen('php://temp', 'w+');
        foreach ([$header, ...$lines] as $line) {
            fputcsv($stream, $line, ';', escape: '');
        }
        rewind($stream);
        $csv = "\u{FEFF}".stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

/**
 * The listings of the lines of a format: the PDF of pdfreporegresos.php and
 * the CSV the legacy screens wrote while generating.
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

    private const string CSV_HEADER = 'CONCEPTO;TIPODOC;Doc Tercero;DV;FECHA;CHEQUE;VALOR;RETENCION EN LA FUENTE;RETE IVA;VALOR PAGO;CONCEPTO;ESTADO';

    /**
     * Kept legacy quirks: ITEM counts 1, 3, 5…; VALOR prints the withholding,
     * not the amount; the description is cut at 25 characters.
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
                (string) (2 * $i + 1),
                (string) $row->egreso,
                (string) $row->orden,
                mb_substr($names[$row->tercero] ?? '', 0, 60),
                $row->fecha,
                number_format($row->retefte, 2, ',', '.'),
                mb_substr($row->detalle, 0, 25),
                $row->fuente,
            ];
        }

        return $lines;
    }

    /**
     * The same bytes as the legacy file: semicolons, no quoting, CR LF.
     *
     * @param  list<FilaExogena>  $rows  as generated
     * @param  array<string, string>  $names  document => name
     */
    public static function csv(array $rows, array $names): string
    {
        $csv = self::CSV_HEADER."\r\n";
        foreach ($rows as $row) {
            $cells = $row->csv;
            // The name goes in the column headed DV.
            $cells[3] = $names[$row->tercero] ?? '';
            $csv .= implode(';', $cells)."\r\n";
        }

        return $csv;
    }

    /**
     * The CSV of the legacy search screens. Its columns were never right: no
     * concept, the status where the third party's document goes, no name and
     * no amount.
     *
     * @param  list<DocumentoExogena>  $documents
     */
    public static function documentsCsv(array $documents): string
    {
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, ['ID_RECAUDO', 'CONCEPTO', 'FECHA', 'DOC TERCERO', 'TERCERO', 'VALOR', 'ESTADO'], ';', escape: '\\');
        foreach ($documents as $document) {
            fputcsv($stream, [$document->id, '', $document->vigencia, $document->estado, '', '0,00', ''], ';', escape: '\\');
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}

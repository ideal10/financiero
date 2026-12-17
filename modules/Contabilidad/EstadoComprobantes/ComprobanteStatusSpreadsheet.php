<?php

declare(strict_types=1);

namespace Modules\Contabilidad\EstadoComprobantes;

use Modules\Contabilidad\ComprobantesSinUtilizar\ComprobantesSinUtilizar;
use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of a Contabilidad > Herramientas > Estado comprobantes report
 * (see ComprobanteStatusReport): the entity, the report's name and its filters
 * on top, then every row of the report, not only the ones the screen has
 * drawn, in the columns of its table, and the totals row when the table
 * has one.
 *
 *     $filters = ComprobanteStatusSpreadsheet::filterLabel('2026-01-01', '2026-03-31', '5', $calculator->voucherTypes());
 *     (new ComprobanteStatusSpreadsheet($issuer, ComprobanteStatusReport::Annulled, $filters, $result->toArray(), '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class ComprobanteStatusSpreadsheet
{
    /**
     * @param  string  $filters  as filterLabel() writes them
     * @param  array<string, mixed>  $report  the report's toArray(): its `entries` and its totals
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ComprobanteStatusReport $kind,
        private string $filters,
        private array $report,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the sheet shows them: the period, the voucher type by
     * name (or "Todos los tipos") and any other condition.
     *
     * @param  list<array{code: string, name: string}>  $voucherTypes  the filter's options
     * @param  list<string>  $conditions
     */
    public static function filterLabel(string $dateFrom, string $dateTo, ?string $voucherType, array $voucherTypes = [], array $conditions = []): string
    {
        $parts = [];
        if ($dateFrom !== '' && $dateTo !== '') {
            $parts[] = 'Del '.self::displayDate($dateFrom).' al '.self::displayDate($dateTo);
        }
        if ($voucherType !== null) {
            $name = '';
            foreach ($voucherTypes as $option) {
                if ($option['code'] === $voucherType) {
                    $name = $option['name'];
                }
            }
            $parts[] = $voucherType === '' ? 'Todos los tipos' : 'Tipo: '.($name !== '' ? $name : $voucherType);
        }

        return implode('   ·   ', [...$parts, ...$conditions]);
    }

    /**
     * The unused numbers report as the other reports come: one entry per
     * number, with its voucher type.
     *
     * @param  list<ComprobantesSinUtilizar>  $gaps
     * @return array{entries: list<array{voucher_type_name: string, voucher_number: string}>}
     */
    public static function unusedNumbers(array $gaps): array
    {
        $entries = [];
        foreach ($gaps as $type) {
            foreach ($type->numbers as $number) {
                $entries[] = ['voucher_type_name' => $type->voucherTypeName, 'voucher_number' => (string) $number];
            }
        }

        return ['entries' => $entries];
    }

    public function build(): Spreadsheet
    {
        $columns = $this->kind->columns();
        $entries = array_values((array) ($this->report['entries'] ?? []));

        $rows = array_map(
            fn (array $entry): array => ListingSpreadsheet::row(array_map(
                fn (array $column): string|int|float|null => self::cell($entry[$column['key']] ?? null),
                $columns,
            )),
            $entries,
        );

        $count = count($entries);
        $noun = $this->kind->noun();
        $label = 'TOTAL '.$count.' '.mb_strtoupper($count === 1 ? $noun : $noun.'s');
        $totalKeys = $this->kind->totals();
        $values = [];
        foreach ($columns as $index => $column) {
            if (isset($totalKeys[$column['key']])) {
                $values[$index] = (float) ($this->report[$totalKeys[$column['key']]] ?? 0.0);
            }
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->kind->title(),
            $this->filters,
            array_map(fn (array $column): array => ['title' => $column['title'], 'width' => $column['width'], 'type' => $column['type']], $columns),
            $rows,
            $this->generatedAt,
            totals: $values !== [] ? ['label' => $label, 'values' => $values] : null,
            notes: $values === [] ? [$count === 1 ? "1 {$noun}" : "{$count} {$noun}s"] : [],
            logoPath: $this->logoPath,
            sheetName: $this->kind->title(),
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * Sends the Excel to the browser as a download.
     */
    public function download(): never
    {
        $spreadsheet = $this->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$this->kind->fileName().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }

    private static function cell(mixed $value): string|int|float|null
    {
        return is_string($value) || is_int($value) || is_float($value) ? $value : null;
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

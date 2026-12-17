<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Liquidación bienes y servicios Buscar screen, on the
 * shared listing layout: the entity (with its logo), the title and the
 * filters on top, then one row per settlement (the annulled ones in grey)
 * with its amounts, its receipt and its status, and the totals of the active
 * settlements at the bottom. Every settlement of the search is listed, not
 * only the page on screen.
 *
 *     $spreadsheet = (new LiquidacionSpreadsheet($issuer, $search, $rows, '11/12/2026 10:30'))->build();
 */
final readonly class LiquidacionSpreadsheet
{
    public const string FILE_NAME = 'liquidaciones_bienes_servicios.xlsx';

    /** The amount keys, by their column index. */
    private const array AMOUNT_COLUMNS = [5 => 'value', 6 => 'vat', 7 => 'total', 8 => 'withholdings'];

    /**
     * @param  list<array{number: string, third_party: string, third_party_name: string, date: string, concept: string, value: float, vat: float, total: float, withholdings: float, receipt: string, status: string}>  $rows  as SettlementRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private LiquidacionSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Código', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contribuyente', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'IVA', 'width' => 14, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Total', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Retenciones', 'width' => 14, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'N° recaudo', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = [];
        $totals = array_fill_keys(array_keys(self::AMOUNT_COLUMNS), 0.0);
        $active = 0;
        foreach ($this->rows as $settlement) {
            $isActive = $settlement['status'] === 'S';
            if ($isActive) {
                $active++;
                foreach (self::AMOUNT_COLUMNS as $index => $key) {
                    $totals[$index] += $settlement[$key];
                }
            }
            $rows[] = ListingSpreadsheet::row([
                $settlement['number'],
                $settlement['date'],
                $settlement['third_party'],
                $settlement['third_party_name'],
                $settlement['concept'],
                $settlement['value'],
                $settlement['vat'],
                $settlement['total'],
                $settlement['withholdings'],
                $settlement['receipt'] !== '0' ? $settlement['receipt'] : '',
                $isActive ? 'Activa' : 'Anulada',
            ], $isActive ? '' : ListingSpreadsheet::MUTED);
        }

        $annulled = count($this->rows) - $active;
        $notes = match (true) {
            $annulled === 0 => [],
            $annulled === 1 => ['1 liquidación anulada, fuera de los totales'],
            default => ["{$annulled} liquidaciones anuladas, fuera de los totales"],
        };

        return (new ListingSpreadsheet(
            $this->issuer,
            'Liquidación bienes y servicios',
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $active === 1 ? 'TOTAL 1 LIQUIDACIÓN ACTIVA' : "TOTAL {$active} LIQUIDACIONES ACTIVAS", 'values' => $totals],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: 'Liquidaciones',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were searched by: the code, the concept or the dates.
     */
    public function filterLabel(): string
    {
        return match (true) {
            $this->search->number !== '' => 'Código: '.$this->search->number,
            $this->search->concept !== '' => 'Concepto: '.$this->search->concept,
            default => 'Del '.self::displayDate($this->search->dateFrom).' al '.self::displayDate($this->search->dateTo),
        };
    }

    private static function displayDate(string $date): string
    {
        $parts = explode('-', $date);

        return count($parts) === 3 ? "{$parts[2]}/{$parts[1]}/{$parts[0]}" : $date;
    }
}

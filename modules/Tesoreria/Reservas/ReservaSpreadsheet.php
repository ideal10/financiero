<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Buscar screen, the columns of teso-buscareservasexcel.php
 * (ID, acuerdo, concepto, fecha, valor, estado) on the shared listing layout.
 * The legacy file held only the rows of the page shown; this one holds every
 * collection the filters find, with their total.
 *
 *     $spreadsheet = (new ReservaSpreadsheet($issuer, $search, $repository->search($search)['rows'], '12/12/2026 10:30'))->build();
 */
final readonly class ReservaSpreadsheet
{
    public const string FILE_NAME = 'reservas.xlsx';

    public const string TITLE = 'Reservas CCPET';

    /**
     * @param  list<array{number: int, agreement: int, concept: string, date: string, value: float}>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private ReservaSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'ID', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Acuerdo', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];

        // The search lists only active collections, so every row is "ACTIVO" as in the legacy file.
        $rows = array_map(fn (array $row): array => ListingSpreadsheet::row([
            $row['number'], $row['agreement'], $row['concept'], $row['date'], $row['value'], 'ACTIVO',
        ]), $this->rows);
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 RESERVA' : "TOTAL {$count} RESERVAS", 'values' => [4 => array_sum(array_column($this->rows, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: 'Reservas CCPET',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were searched by; a single date does not filter, so it is not shown.
     */
    public function filterLabel(): string
    {
        $parts = array_filter([
            $this->search->number !== '' ? 'ID: '.$this->search->number : '',
            $this->search->agreement !== '' ? 'Acuerdo: '.$this->search->agreement : '',
            $this->search->filtersByDate() ? 'Del '.self::displayDate($this->search->dateFrom).' al '.self::displayDate($this->search->dateTo) : '',
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Buscar screen, the columns of teso-buscanotasbancariasexcel.php
 * (nota, fecha, concepto, valor, estado) on the shared listing layout, with
 * every note the filters find and their total. The legacy file mapped a
 * reversed note to "Anulado"; each state now has its own label. Annulled
 * and reversed notes are greyed and left out of the total.
 *
 *     $spreadsheet = (new NotaBancariaSpreadsheet($issuer, $search, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class NotaBancariaSpreadsheet
{
    public const string FILE_NAME = 'notas_bancarias.xlsx';

    public const string TITLE = 'Notas bancarias';

    /**
     * @param  list<array{number: int, date: string, concept: string, value: float, status: string, status_label: string}>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private NotaBancariaSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Nota bancaria', 'width' => 14, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $row['date'], $row['concept'], $row['value'], mb_strtoupper($row['status_label'])],
            $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $active = array_filter($this->rows, fn (array $row): bool => $row['status'] === 'S');
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 NOTA (ACTIVAS)' : "TOTAL {$count} NOTAS (ACTIVAS)", 'values' => [3 => array_sum(array_column($active, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: 'Notas bancarias',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were searched by; a single date does not filter, so it is not shown.
     */
    public function filterLabel(): string
    {
        $parts = array_filter([
            $this->search->number !== '' ? 'Nota: '.$this->search->number : '',
            $this->search->text !== '' ? 'Concepto: '.$this->search->text : '',
            $this->search->filtersByDate() ? 'Del '.self::displayDate($this->search->from).' al '.self::displayDate($this->search->to) : '',
            $this->search->status !== '' ? 'Estado: '.NotaBancariaDetail::STATUSES[$this->search->status] : '',
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

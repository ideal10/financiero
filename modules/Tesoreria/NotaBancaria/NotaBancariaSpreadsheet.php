<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: una fila por nota, con todas las de la búsqueda (no solo
 * la página en pantalla). Las anuladas y reversadas salen en gris y no suman.
 *
 *     $spreadsheet = (new NotaBancariaSpreadsheet($issuer, $search, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class NotaBancariaSpreadsheet
{
    public const string FILE_NAME = 'notas_bancarias.xlsx';

    public const string TITLE = 'Notas bancarias';

    /**
     * @param  list<array{number: int, date: string, concept: string, documents: string, accounts: string, charges: string, value: float, status: string, status_label: string}>  $rows  las de NotaBancariaRepository::search()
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
            ['title' => 'Concepto', 'width' => 56, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Doc. banco', 'width' => 18, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta bancaria', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Gasto o ingreso', 'width' => 44, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $row['date'], $row['concept'], $row['documents'], $row['accounts'], $row['charges'], $row['value'], mb_strtoupper($row['status_label'])],
            $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $count = count($active);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 NOTA ACTIVA' : "TOTAL {$count} NOTAS ACTIVAS", 'values' => [6 => round(array_sum(array_column($active, 'value')), 2)]],
            logoPath: $this->logoPath,
            sheetName: 'Notas bancarias',
            subject: 'Tesorería',
        ))->build();
    }
}

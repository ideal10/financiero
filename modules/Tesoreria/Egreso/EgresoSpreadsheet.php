<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: una fila por egreso, con todos los de la búsqueda (no solo
 * la página en pantalla). Los anulados y reversados salen en gris y no suman.
 *
 *     $spreadsheet = (new EgresoSpreadsheet($issuer, $search, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class EgresoSpreadsheet
{
    public const string FILE_NAME = 'egresos.xlsx';

    /**
     * @param  list<array{number: int, order: string, date: string, third_party: string, third_party_name: string, concept: string, gross: float, withheld: float, value: float, payment: string, document: string, is_partial: bool, status: string, status_label: string}>  $rows  las de EgresoDetailRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private EgresoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Egreso', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Obligación', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Beneficiario', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Retenciones', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Valor pagado', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Pago', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Forma de pago', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cheque o transferencia', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Estado', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [
                $row['number'], $row['date'], $row['order'], $row['third_party'], $row['third_party_name'], $row['concept'],
                $row['gross'], $row['withheld'], $row['value'], $row['is_partial'] ? 'Parcial' : 'Total', $row['payment'], $row['document'], mb_strtoupper($row['status_label']),
            ],
            $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $count = count($active);
        $sum = static fn (string $column): float => round(array_sum(array_column($active, $column)), 2);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Egresos',
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 EGRESO ACTIVO' : "TOTAL {$count} EGRESOS ACTIVOS", 'values' => [6 => $sum('gross'), 7 => $sum('withheld'), 8 => $sum('value')]],
            logoPath: $this->logoPath,
            sheetName: 'Egresos',
            subject: 'Tesorería',
        ))->build();
    }
}

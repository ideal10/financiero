<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: una fila por obligación, con todas las de la búsqueda (no
 * solo la página en pantalla). Las anuladas y reversadas salen en gris y no
 * suman.
 *
 *     $spreadsheet = (new ObligacionSpreadsheet($issuer, $search, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class ObligacionSpreadsheet
{
    public const string FILE_NAME = 'obligaciones.xlsx';

    public const string TITLE = 'Obligaciones';

    /**
     * @param  list<array{number: int, date: string, rp: int, third_party: string, third_party_name: string, concept: string, value: float, withheld: float, net: float, balance: float, payment: string, status: string, status_label: string}>  $rows  las de ObligacionRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private ObligacionSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Obligación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'RP', 'width' => 9, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tercero', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Retenciones', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Neto a pagar', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Saldo por pagar', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Egreso', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Estado', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
        ];
        $isCounted = static fn (array $row): bool => in_array($row['status'], ['S', 'A', 'P'], true);
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [
                $row['number'], $row['date'], $row['rp'], $row['third_party'], $row['third_party_name'], $row['concept'],
                $row['value'], $row['withheld'], $row['net'], $row['balance'], $row['payment'], mb_strtoupper($row['status_label']),
            ],
            $isCounted($row) ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $counted = array_filter($this->rows, $isCounted);
        $count = count($counted);
        $sum = static fn (string $column): float => round(array_sum(array_column($counted, $column)), 2);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 OBLIGACIÓN VIGENTE' : "TOTAL {$count} OBLIGACIONES VIGENTES", 'values' => [6 => $sum('value'), 7 => $sum('withheld'), 8 => $sum('net'), 9 => $sum('balance')]],
            logoPath: $this->logoPath,
            sheetName: 'Obligaciones',
            subject: 'Tesorería',
        ))->build();
    }
}

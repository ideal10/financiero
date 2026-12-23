<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar recaudos de bienes y servicios: todos los encontrados, no
 * solo la página, con el valor, las retenciones, el IVA y el neto, y el total
 * de los activos. Los demás salen en gris y no suman.
 *
 *     (new IngresoSpreadsheet($issuer, $search, $repository->search($search->allPages())['rows'], '23/12/2026 10:30'))->build();
 */
final readonly class IngresoSpreadsheet
{
    public const string FILE_NAME = 'recaudos_bienes_servicios.xlsx';

    /** Las columnas de valores: campo de la fila => columna. */
    private const array AMOUNTS = ['value' => 7, 'withheld' => 8, 'vat_total' => 9, 'net_value' => 10];

    /**
     * @param  list<array<string, mixed>>  $rows  como las da IngresoRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private IngresoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [
                $row['number'],
                implode('/', array_reverse(explode('-', $row['date']))),
                $row['settlement'],
                $row['concept'],
                $row['third_party'],
                $row['third_party_name'],
                $row['account'],
                $row['value'],
                $row['withheld'],
                $row['vat_total'],
                $row['net_value'],
                strtoupper($row['status_label']),
            ],
            $row['status'] === IngresoDetail::ACTIVE ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === IngresoDetail::ACTIVE);
        $totals = [];
        foreach (self::AMOUNTS as $field => $column) {
            $totals[$column] = (float) array_sum(array_column($active, $field));
        }
        $count = count($active);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Recaudos de bienes y servicios',
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Liquidación', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'CC/NIT', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Contribuyente', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Valor sin IVA', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Retenciones', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'IVA', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Neto', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 RECAUDO ACTIVO' : "TOTAL {$count} RECAUDOS ACTIVOS", 'values' => $totals],
            logoPath: $this->logoPath,
            sheetName: 'Recaudos',
            subject: 'Tesorería',
        ))->build();
    }
}

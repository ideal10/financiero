<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todas las liquidaciones encontradas, no solo la página,
 * con el total de las vigentes. Las anuladas y reversadas salen en gris y no
 * suman.
 *
 *     (new LiquidacionSpreadsheet($issuer, $search, $repository->search($search->allPages()), '23/12/2026 10:30'))->build();
 */
final readonly class LiquidacionSpreadsheet
{
    public const string FILE_NAME = 'liquidaciones_otros_tributos.xlsx';

    public const string TITLE = 'Liquidación de otros tributos';

    /**
     * @param  array{rows: list<array{number: int, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string, status_label: string, collection: int|null, invoice: string}>, total: int, amount: float}  $found
     */
    public function __construct(
        private Issuer $issuer,
        private LiquidacionSearch $search,
        private array $found,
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
                $row['concept'],
                $row['third_party'],
                $row['third_party_name'],
                (string) ($row['collection'] ?? ''),
                $row['invoice'],
                $row['value'],
                strtoupper($row['status_label']),
            ],
            in_array($row['status'], [Liquidacion::ANNULLED, Liquidacion::REVERSED], true) ? ListingSpreadsheet::MUTED : '',
        ), $this->found['rows']);
        $total = $this->found['total'];

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Concepto', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'CC/NIT', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Tercero', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Recibo de caja', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Factura', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: [
                'label' => $total === 1 ? 'TOTAL 1 LIQUIDACIÓN (VIGENTES)' : "TOTAL {$total} LIQUIDACIONES (VIGENTES)",
                'values' => [7 => $this->found['amount']],
            ],
            logoPath: $this->logoPath,
            sheetName: 'Otros tributos',
            subject: 'Tesorería',
        ))->build();
    }
}

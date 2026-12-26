<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todas las consignaciones encontradas, las anuladas en
 * gris y fuera del total.
 */
final readonly class ConsignacionSpreadsheet
{
    public const string FILE_NAME = 'consignaciones.xlsx';

    public const string TITLE = 'Consignaciones';

    /**
     * @param  list<array{number: int, date: string, concept: string, accounts: string, transactions: string, value: float, status: string, status_label: string}>  $rows  como las da ConsignacionRepository::search()
     * @param  string  $generatedAt  cuándo se hizo, para el encabezado
     * @param  string  $logoPath  el escudo, que no sale si el archivo no existe
     */
    public function __construct(
        private Issuer $issuer,
        private ConsignacionSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Número', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Transacción', 'width' => 24, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta bancaria', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $annulled = count($this->rows) - count($active);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [(string) $row['number'], $row['date'], $row['concept'], $row['transactions'], $row['accounts'], $row['value'], $row['status_label']],
                $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
            ), $this->rows),
            $this->generatedAt,
            totals: ['label' => count($active) === 1 ? 'TOTAL 1 CONSIGNACIÓN' : 'TOTAL '.count($active).' CONSIGNACIONES', 'values' => [5 => (float) array_sum(array_column($active, 'value'))]],
            notes: match ($annulled) {
                0 => [],
                1 => ['1 consignación anulada, fuera del total'],
                default => ["{$annulled} consignaciones anuladas, fuera del total"],
            },
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }
}

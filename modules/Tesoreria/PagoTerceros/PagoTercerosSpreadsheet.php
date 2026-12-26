<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todos los pagos encontrados, los anulados en gris y fuera
 * del total.
 */
final readonly class PagoTercerosSpreadsheet
{
    public const string FILE_NAME = 'pagos_recaudo_terceros.xlsx';

    public const string TITLE = 'Pagos de recaudo a terceros';

    /**
     * @param  string  $filters  los filtros en palabras (PagoTercerosSearch::label())
     * @param  list<array{number: int, date: string, from: string, to: string, third_party: string, third_party_name: string, concept: string, account: string, payment: string, document: string, value: float, status: string, status_label: string}>  $rows  como las da PagoTercerosRepository::search()
     * @param  string  $generatedAt  cuándo se hizo, para el encabezado
     * @param  string  $logoPath  el escudo, que no sale si el archivo no existe
     */
    public function __construct(
        private Issuer $issuer,
        private string $filters,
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
            ['title' => 'Desde', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Hasta', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tercero', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Forma de pago', 'width' => 15, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cheque o transferencia', 'width' => 18, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor pagado', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $annulled = count($this->rows) - count($active);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filters,
            $columns,
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [(string) $row['number'], $row['date'], $row['from'], $row['to'], $row['third_party'], $row['third_party_name'], $row['concept'], $row['payment'], $row['account'], $row['document'], $row['value'], $row['status_label']],
                $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
            ), $this->rows),
            $this->generatedAt,
            totals: ['label' => count($active) === 1 ? 'TOTAL 1 PAGO' : 'TOTAL '.count($active).' PAGOS', 'values' => [10 => round((float) array_sum(array_column($active, 'value')), 2)]],
            notes: match ($annulled) {
                0 => [],
                1 => ['1 pago anulado, fuera del total'],
                default => ["{$annulled} pagos anulados, fuera del total"],
            },
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }
}

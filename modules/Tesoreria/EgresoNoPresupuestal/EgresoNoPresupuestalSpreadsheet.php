<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todos los egresos encontrados, los anulados en gris y
 * fuera del total.
 */
final readonly class EgresoNoPresupuestalSpreadsheet
{
    public const string FILE_NAME = 'egresos_no_presupuestales.xlsx';

    public const string TITLE = 'Egresos no presupuestales';

    /**
     * @param  list<array{number: int, date: string, third_party: string, third_party_name: string, concept: string, account: string, payment: string, document: string, value: float, withheld: float, net: float, status: string, status_label: string}>  $rows  como las da EgresoNoPresupuestalRepository::search()
     * @param  string  $generatedAt  cuándo se hizo, para el encabezado
     * @param  string  $logoPath  el escudo, que no sale si el archivo no existe
     */
    public function __construct(
        private Issuer $issuer,
        private EgresoNoPresupuestalSearch $search,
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
            ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tercero', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Forma de pago', 'width' => 15, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cheque o transferencia', 'width' => 18, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Retenciones', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Neto pagado', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $annulled = count($this->rows) - count($active);
        $sum = static fn (string $column): float => round((float) array_sum(array_column($active, $column)), 2);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [(string) $row['number'], $row['date'], $row['third_party'], $row['third_party_name'], $row['concept'], $row['payment'], $row['account'], $row['document'], $row['value'], $row['withheld'], $row['net'], $row['status_label']],
                $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
            ), $this->rows),
            $this->generatedAt,
            totals: ['label' => count($active) === 1 ? 'TOTAL 1 EGRESO' : 'TOTAL '.count($active).' EGRESOS', 'values' => [8 => $sum('value'), 9 => $sum('withheld'), 10 => $sum('net')]],
            notes: match ($annulled) {
                0 => [],
                1 => ['1 egreso anulado, fuera del total'],
                default => ["{$annulled} egresos anulados, fuera del total"],
            },
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }
}

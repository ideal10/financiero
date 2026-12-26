<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todos los cierres encontrados, los anulados en gris y
 * fuera de los totales.
 */
final readonly class CierreCajaSpreadsheet
{
    public const string FILE_NAME = 'cierres_de_caja.xlsx';

    public const string TITLE = 'Cierres de caja';

    /**
     * @param  list<array{number: int, date: string, recorded_on: string, cash: float, bank: float, collected: float, counted: float, difference: float, user: string, observation: string, status: string, status_label: string}>  $rows  como las da CierreCajaRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private CierreCajaSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $amount = static fn (string $title): array => ['title' => $title, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT];
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $annulled = count($this->rows) - count($active);
        $sum = static fn (string $field): float => round(array_sum(array_column($active, $field)), 2);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Día cerrado', 'width' => 13, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Hecho el', 'width' => 13, 'type' => ListingSpreadsheet::DATE],
                $amount('Recaudado en caja'),
                $amount('Recaudado en bancos'),
                $amount('Total recaudado'),
                $amount('Total contado'),
                $amount('Diferencia'),
                ['title' => 'Hecho por', 'width' => 30, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Observación', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [(string) $row['number'], $row['date'], $row['recorded_on'], $row['cash'], $row['bank'], $row['collected'], $row['counted'], $row['difference'], $row['user'], $row['observation'], $row['status_label']],
                $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
            ), $this->rows),
            $this->generatedAt,
            totals: [
                'label' => count($active) === 1 ? 'TOTAL 1 CIERRE' : 'TOTAL '.count($active).' CIERRES',
                'values' => [3 => $sum('cash'), 4 => $sum('bank'), 5 => $sum('collected'), 6 => $sum('counted'), 7 => $sum('difference')],
            ],
            notes: match ($annulled) {
                0 => [],
                1 => ['1 cierre anulado, fuera de los totales'],
                default => ["{$annulled} cierres anulados, fuera de los totales"],
            },
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }
}

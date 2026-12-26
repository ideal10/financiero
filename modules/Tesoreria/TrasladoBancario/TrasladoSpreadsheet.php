<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todos los traslados encontrados, los anulados y reversados
 * en gris y fuera del total.
 */
final readonly class TrasladoSpreadsheet
{
    public const string FILE_NAME = 'traslados-bancarios.xlsx';

    public const string TITLE = 'Traslados bancarios';

    /**
     * @param  list<array{number: int, date: string, concept: string, movement: string, transactions: string, origin: string, destination: string, value: float, status: string, status_label: string, is_pending_return: bool}>  $rows  como las da TrasladoRepository::search()
     * @param  string  $generatedAt  cuándo se hizo, para el encabezado
     * @param  string  $logoPath  el escudo, que no sale si el archivo no existe
     */
    public function __construct(
        private Issuer $issuer,
        private TrasladoSearch $search,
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
            ['title' => 'Movimiento', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Transacción', 'width' => 16, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta de origen', 'width' => 24, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta de destino', 'width' => 24, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
        ];
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $excluded = count($this->rows) - count($active);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [
                    (string) $row['number'], $row['date'], $row['concept'], $row['movement'], $row['transactions'], $row['origin'], $row['destination'], $row['value'],
                    $row['is_pending_return'] ? 'SSF por devolver' : $row['status_label'],
                ],
                $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
            ), $this->rows),
            $this->generatedAt,
            totals: ['label' => count($active) === 1 ? 'TOTAL 1 TRASLADO' : 'TOTAL '.count($active).' TRASLADOS', 'values' => [7 => (float) array_sum(array_column($active, 'value'))]],
            notes: match ($excluded) {
                0 => [],
                1 => ['1 traslado anulado o reversado, fuera del total'],
                default => ["{$excluded} traslados anulados o reversados, fuera del total"],
            },
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }
}

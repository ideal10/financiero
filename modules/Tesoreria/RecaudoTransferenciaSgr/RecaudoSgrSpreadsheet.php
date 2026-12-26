<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: los recaudos encontrados, de todas las páginas, con las
 * columnas de la tabla. Los que no están activos van en gris y por fuera del
 * total.
 */
final readonly class RecaudoSgrSpreadsheet
{
    public const string FILE_NAME = 'recaudos_transferencia_sgr.xlsx';

    public const string TITLE = 'Recaudos transferencia SGR';

    /**
     * @param  list<array{number: int, date: string, concept: string, third_party: string, third_party_name: string, bank_account_number: string, destination_label: string, value: float, withheld: float, status: string, status_label: string}>  $rows  como las devuelve RecaudoSgrRepository::search()
     * @param  string  $generatedAt  cuándo se hizo, como sale bajo el título
     * @param  string  $logoPath  el escudo de la entidad; se omite si no existe
     */
    public function __construct(
        private Issuer $issuer,
        private RecaudoSgrSearch $search,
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
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contribuyente', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Destino', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cuenta bancaria', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Retenciones', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ];
        $active = array_values(array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S'));
        $counted = count($active);
        $void = count($this->rows) - $counted;

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            array_map(static fn (array $row): array => ListingSpreadsheet::row([
                (string) $row['number'],
                $row['date'],
                $row['concept'],
                $row['third_party'],
                $row['third_party_name'],
                $row['destination_label'],
                $row['bank_account_number'],
                $row['withheld'],
                $row['value'],
                $row['status_label'],
            ], $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED), $this->rows),
            $this->generatedAt,
            totals: [
                'label' => $counted === 1 ? 'TOTAL 1 RECAUDO' : "TOTAL {$counted} RECAUDOS",
                'values' => [7 => (float) array_sum(array_column($active, 'withheld')), 8 => (float) array_sum(array_column($active, 'value'))],
            ],
            notes: $void === 0 ? [] : [$void === 1 ? '1 recaudo anulado, fuera del total' : "{$void} recaudos anulados, fuera del total"],
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }
}

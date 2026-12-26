<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar recibos de caja: todos los encontrados, no solo la
 * página, con el total de los activos. Los demás salen en gris y no suman.
 *
 *     (new ReciboCajaSpreadsheet($issuer, $search, $repository->search($search->allPages(), withAddress: true)['rows'], '11/12/2026 10:30'))->build();
 */
final readonly class ReciboCajaSpreadsheet
{
    public const string FILE_NAME = 'recibos_caja.xlsx';

    /**
     * @param  list<array{number: string, concept: string, date: string, third_party: string, third_party_name: string, address: string, value: float, settlement: string, type: string, type_label: string, account: string, status: string, status_label: string}>  $rows  as ReciboCajaRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ReciboCajaSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Recibo', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Tipo', 'width' => 18, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contribuyente', 'width' => 32, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Dirección', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'N° liquidación', 'width' => 13, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = [];
        $total = 0.0;
        $counted = 0;
        foreach ($this->rows as $receipt) {
            $isVoid = $receipt['status'] !== ReciboCajaDetail::ACTIVE;
            if (! $isVoid) {
                $total += $receipt['value'];
                $counted++;
            }
            $rows[] = ListingSpreadsheet::row([
                $receipt['number'],
                $receipt['date'],
                $receipt['type_label'],
                $receipt['third_party'],
                $receipt['third_party_name'],
                $receipt['address'],
                $receipt['concept'],
                $receipt['value'],
                $receipt['settlement'],
                $receipt['status_label'],
            ], $isVoid ? ListingSpreadsheet::MUTED : '');
        }

        $void = count($this->rows) - $counted;
        $notes = match (true) {
            $void === 0 => [],
            $void === 1 => ['1 recibo anulado o reversado, fuera del total'],
            default => ["{$void} recibos anulados o reversados, fuera del total"],
        };

        return (new ListingSpreadsheet(
            $this->issuer,
            'Recibos de caja',
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $counted === 1 ? 'TOTAL 1 RECIBO' : "TOTAL {$counted} RECIBOS", 'values' => [7 => $total]],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: 'Recibos de caja',
            subject: 'Tesorería',
        ))->build();
    }
}

<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Radicar destino de compra › Buscar, on the shared listing
 * layout: the entity (with its logo), the title and the filters on top, then
 * one row per filing with the columns of the legacy export (code, date, RP,
 * fiscal year, contract, third party, purpose, value and status; the
 * annulled and reversed ones in grey), and the total of the active ones at
 * the bottom. Every filing of the search is listed, not only the page on
 * screen.
 *
 *     $spreadsheet = (new PurchaseDestinationSpreadsheet($issuer, $search, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class PurchaseDestinationSpreadsheet
{
    public const string FILE_NAME = 'listado_radicar_destino_compra.xlsx';

    private const string ACTIVE = 'S';

    /**
     * @param  list<array{id: string, date: string, budget_commitment: string, fiscal_year: string, contract: string, third_party: string, third_party_name: string, purpose: string, value: string, status: string}>  $rows  as PurchaseDestinationRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private PurchaseDestinationSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Código radicado', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'RP', 'width' => 9, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Vigencia', 'width' => 9, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Número contrato', 'width' => 13, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cédula / Nit', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 32, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Objeto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = [];
        $total = 0.0;
        $active = 0;
        foreach ($this->rows as $filing) {
            $isActive = $filing['status'] === self::ACTIVE;
            if ($isActive) {
                $total += (float) $filing['value'];
                $active++;
            }
            $rows[] = ListingSpreadsheet::row([
                $filing['id'],
                $filing['date'],
                $filing['budget_commitment'],
                $filing['fiscal_year'],
                $filing['contract'],
                $filing['third_party'],
                $filing['third_party_name'],
                $filing['purpose'],
                (float) $filing['value'],
                PurchaseDestinationSearch::statusLabel($filing['status']),
            ], $isActive ? '' : ListingSpreadsheet::MUTED);
        }

        $void = count($this->rows) - $active;
        $notes = match (true) {
            $void === 0 => [],
            $void === 1 => ['1 radicado anulado o reversado, fuera del total'],
            default => ["{$void} radicados anulados o reversados, fuera del total"],
        };

        return (new ListingSpreadsheet(
            $this->issuer,
            'Radicar destino de compra',
            $this->search->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $active === 1 ? 'TOTAL 1 RADICADO' : "TOTAL {$active} RADICADOS", 'values' => [8 => $total]],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: 'Radicados',
            subject: 'Contabilidad',
        ))->build();
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Buscar screen: the columns of its table (código, concepto,
 * CC/NIT, nombre, fecha, medio de pago, total, estado) on the shared listing
 * layout. It holds every settlement the filters find, not the page shown,
 * with the total of the live ones (active and paid); the annulled and
 * reversed ones are greyed and left out of it.
 *
 *     $spreadsheet = (new LiquidacionTransferenciaSpreadsheet($issuer, $filters, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class LiquidacionTransferenciaSpreadsheet
{
    public const string FILE_NAME = 'liquidaciones_transferencia.xlsx';

    public const string TITLE = 'Liquidación de recaudo de transferencia';

    /**
     * @param  list<LiquidacionTransferenciaListed>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private LiquidacionTransferenciaFilters $filters,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Concepto', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'CC/NIT', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Medio de pago', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Total', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(fn (LiquidacionTransferenciaListed $row): array => ListingSpreadsheet::row(
            [
                $row->number,
                $row->concept,
                $row->thirdParty,
                $row->thirdPartyName,
                $row->date,
                $row->payment,
                $row->value,
                strtoupper(LiquidacionTransferencia::statusLabel($row->status, $row->collection)),
            ],
            $row->isAnnulled() ? ListingSpreadsheet::MUTED : '',
        ), $this->rows);
        $live = array_filter($this->rows, fn (LiquidacionTransferenciaListed $row): bool => ! $row->isAnnulled());
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filters->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => $count === 1 ? 'TOTAL 1 LIQUIDACIÓN (VIGENTES)' : "TOTAL {$count} LIQUIDACIONES (VIGENTES)",
                'values' => [6 => array_sum(array_map(fn (LiquidacionTransferenciaListed $row): float => $row->value, $live))],
            ],
            logoPath: $this->logoPath,
            sheetName: 'Liquidación transferencia',
            subject: 'Tesorería',
        ))->build();
    }
}

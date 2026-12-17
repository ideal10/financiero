<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OrdenPago;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the accounts-payable settlements screen's (liquidaciones
 * CxP) list of payment orders, in the interface palette (see
 * ListingSpreadsheet): one row each with the screen's columns (annulled
 * ones in grey) and the total of their amounts.
 *
 *     $spreadsheet = (new ListadoOrdenesPagoSpreadsheet($issuer, $list, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class ListadoOrdenesPagoSpreadsheet
{
    public const string FILE_NAME = 'liquidaciones_cxp.xlsx';

    private const array COLUMNS = [
        ['title' => 'Orden de pago', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Vigencia', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Número RP', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Tercero', 'width' => 34],
        ['title' => 'Detalle', 'width' => 45],
        ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ListadoOrdenesPago $list,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (array $row): array => ListingSpreadsheet::row([
            $row['number'],
            $row['fiscalYear'],
            $row['budgetRegistration'],
            $row['beneficiary'],
            $row['concept'],
            $row['amount'],
            $row['date'],
            $row['status'],
        ], $row['status'] === 'Anulado' ? ListingSpreadsheet::MUTED : ''), $this->list->rows);
        $count = count($this->list->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Liquidaciones CxP',
            $count === 1 ? '1 liquidación' : "{$count} liquidaciones",
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [5 => $this->list->total()]],
            logoPath: $this->logoPath,
            sheetName: 'Liquidaciones CxP',
            subject: 'Tesorería',
        ))->build();
    }
}

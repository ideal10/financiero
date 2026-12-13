<?php

declare(strict_types=1);

namespace App\Treasury\Disbursement;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the check-issuing screen's (girar cheques) list of
 * disbursements, in the interface palette (see ListingSpreadsheet): one row
 * each with the screen's columns (annulled ones in grey) and the total of
 * their amounts.
 *
 *     $spreadsheet = (new DisbursementListSpreadsheet($issuer, $list, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class DisbursementListSpreadsheet
{
    public const string FILE_NAME = 'giro_cheques.xlsx';

    private const array COLUMNS = [
        ['title' => 'Egreso', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Orden de pago', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre', 'width' => 34],
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Concepto', 'width' => 45],
        ['title' => 'Medio de pago', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private DisbursementList $list,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (array $row): array => ListingSpreadsheet::row([
            $row['number'],
            $row['paymentOrder'],
            $row['beneficiary'],
            $row['date'],
            $row['amount'],
            $row['concept'],
            $row['paymentMethod'],
            $row['status'],
        ], $row['status'] === 'Anulado' ? ListingSpreadsheet::MUTED : ''), $this->list->rows);
        $count = count($this->list->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Giro de cheques',
            $count === 1 ? '1 egreso' : "{$count} egresos",
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [4 => $this->list->total()]],
            logoPath: $this->logoPath,
            sheetName: 'Giro de cheques',
            subject: 'Tesorería',
        ))->build();
    }
}

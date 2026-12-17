<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Movimientos por periodo, in the interface palette (see
 * ListingSpreadsheet): the entity, the title and the filters on top; a band
 * per voucher (its date, type and number, as the screen shows it) over its
 * lines, each with every column so the sheet can be filtered and sorted;
 * and the period's debits and credits at the bottom. The legacy export
 * labelled the fourth to sixth columns wrongly; here each heading names its
 * column.
 *
 *     $spreadsheet = (new MovimientosPeriodoSpreadsheet($issuer, $result, $criteria, 'Recibo de caja', '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class MovimientosPeriodoSpreadsheet
{
    public const string FILE_NAME = 'movimientos_por_periodo.xlsx';

    private const array COLUMNS = [
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Tipo comprobante', 'width' => 22],
        ['title' => 'Número comprobante', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre cuenta', 'width' => 30],
        ['title' => 'CC', 'width' => 6, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Tercero', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre tercero', 'width' => 30],
        ['title' => 'Detalle', 'width' => 40],
        ['title' => 'Débitos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Créditos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $voucherTypeName  the name of the filtered voucher type, blank for every type
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private MovimientosPeriodoResult $movements,
        private MovimientosPeriodoCriteria $criteria,
        private string $voucherTypeName,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the exports print them, e.g. "Del 01/03/2026 al
     * 31/03/2026   ·   Tipo de comprobante: Recibo de caja".
     */
    public static function filterLabel(MovimientosPeriodoCriteria $criteria, string $voucherTypeName): string
    {
        $date = fn (string $value): string => implode('/', array_reverse(explode('-', $value)));

        return 'Del '.$date($criteria->dateFrom).' al '.$date($criteria->dateTo)
            .'   ·   Tipo de comprobante: '.($criteria->voucherType === '' ? 'Todos' : ($voucherTypeName !== '' ? $voucherTypeName : $criteria->voucherType));
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        foreach ($this->movements->entries as $entry) {
            if ($entry->startsVoucher) {
                $rows[] = ListingSpreadsheet::row([$entry->date, $entry->voucherTypeName, $entry->voucherNumber], ListingSpreadsheet::GROUP);
            }
            $rows[] = ListingSpreadsheet::row([
                $entry->date,
                $entry->voucherTypeName,
                $entry->voucherNumber,
                $entry->account,
                $entry->accountName,
                $entry->costCenter,
                $entry->thirdParty,
                $entry->thirdPartyName,
                $entry->detail,
                $entry->debit,
                $entry->credit,
            ]);
        }
        $lines = count($this->movements->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Movimientos por periodo',
            self::filterLabel($this->criteria, $this->voucherTypeName),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => $lines === 1 ? 'TOTAL 1 MOVIMIENTO' : "TOTAL {$lines} MOVIMIENTOS",
                'values' => [9 => $this->movements->totalDebits, 10 => $this->movements->totalCredits],
            ],
            logoPath: $this->logoPath,
            sheetName: 'Movimientos',
            subject: 'Contabilidad',
        ))->build();
    }
}

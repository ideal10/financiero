<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTercero;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Auxiliar por tercero, in the interface palette
 * (ListingSpreadsheet): the third party, the period and the cost center on
 * top, the opening balance, one row per voucher line with its running
 * balance and the totals at the bottom. The balances go with the 14
 * significant digits the legacy screen handed its exports
 * (ThirdPartyMovementsResult::exported()).
 *
 *     $spreadsheet = (new ThirdPartyMovementsSpreadsheet($issuer, $criteria, $result, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class ThirdPartyMovementsSpreadsheet
{
    public const string FILE_NAME = 'auxiliar_tercero.xlsx';

    private const array COLUMNS = [
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Tipo comprobante', 'width' => 22],
        ['title' => 'No. comprobante', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'CC', 'width' => 7, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre cuenta', 'width' => 30],
        ['title' => 'Detalle', 'width' => 40],
        ['title' => 'Saldo anterior', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Débitos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Créditos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo final', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ThirdPartyMovementsCriteria $criteria,
        private ThirdPartyMovementsResult $movements,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the Excel and the PDF print them, e.g. "Tercero 1001 -
     * ANA PEREZ · Del 01/03/2026 al 31/03/2026 · Centro de costo 01".
     */
    public static function filterLabel(ThirdPartyMovementsCriteria $criteria, ThirdPartyMovementsResult $movements): string
    {
        return implode('   ·   ', array_filter([
            'Tercero '.implode(' - ', array_filter([$criteria->thirdParty, $movements->thirdPartyName])),
            'Del '.self::date($criteria->dateFrom).' al '.self::date($criteria->dateTo),
            $criteria->costCenter !== '' ? 'Centro de costo '.$criteria->costCenter : '',
        ]));
    }

    public function build(): Spreadsheet
    {
        $rows = [ListingSpreadsheet::row(['', '', '', '', '', '', 'Saldo inicial', '', '', '', ThirdPartyMovementsResult::exported($this->movements->openingBalance)], ListingSpreadsheet::SUBTOTAL)];
        foreach ($this->movements->entries as $entry) {
            $rows[] = ListingSpreadsheet::row([
                $entry->date,
                $entry->voucherTypeName,
                $entry->voucherNumber,
                $entry->costCenter,
                $entry->account,
                $entry->accountName,
                $entry->detail,
                ThirdPartyMovementsResult::exported($entry->balanceBefore),
                $entry->debit,
                $entry->credit,
                ThirdPartyMovementsResult::exported($entry->balanceAfter),
            ]);
        }
        $totals = $this->movements->exportedTotals();
        $count = count($this->movements->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Auxiliar por tercero',
            self::filterLabel($this->criteria, $this->movements),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTALES (1 MOVIMIENTO)' : "TOTALES ({$count} MOVIMIENTOS)", 'values' => [
                7 => $totals['opening_balance'],
                8 => $totals['total_debits'],
                9 => $totals['total_credits'],
                10 => $totals['closing_balance'],
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Auxiliar tercero',
            subject: 'Contabilidad',
        ))->build();
    }

    private static function date(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

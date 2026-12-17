<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTerceroCuenta;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Auxiliar por tercero y cuenta, in the interface palette
 * (ListingSpreadsheet): the third party, the accounts, the period and the
 * cost center on top, the opening balance, one row per voucher line with
 * its running balance and the totals at the bottom. The balances and totals
 * go with the 14 significant digits the legacy screen handed its exports
 * (AuxiliarTerceroCuentaResult::exported()).
 *
 *     $spreadsheet = (new AuxiliarTerceroCuentaSpreadsheet($issuer, $criteria, $result, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class AuxiliarTerceroCuentaSpreadsheet
{
    public const string FILE_NAME = 'auxiliar_tercero_cuenta.xlsx';

    private const array COLUMNS = [
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Tipo comprobante', 'width' => 20],
        ['title' => 'No. comprobante', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'CC', 'width' => 7, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre cuenta', 'width' => 28],
        ['title' => 'Detalle', 'width' => 36],
        ['title' => 'Tercero', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre tercero', 'width' => 28],
        ['title' => 'Saldo anterior', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Débito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Crédito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Nuevo saldo', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private AuxiliarTerceroCuentaCriteria $criteria,
        private AuxiliarTerceroCuentaResult $ledger,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the Excel prints them, e.g. "Tercero 1001 - ANA PEREZ ·
     * Cuentas 1105 a 1110 · Del 01/03/2026 al 31/03/2026 · Centro de costo 01".
     */
    public static function filterLabel(AuxiliarTerceroCuentaCriteria $criteria, AuxiliarTerceroCuentaResult $ledger): string
    {
        $accounts = match (true) {
            $criteria->accountTo === '' => '',
            $criteria->accountFrom === $criteria->accountTo => 'Cuenta '.$criteria->accountFrom,
            default => 'Cuentas '.($criteria->accountFrom !== '' ? $criteria->accountFrom : 'desde el inicio').' a '.$criteria->accountTo,
        };

        return implode('   ·   ', array_filter([
            $criteria->thirdParty !== '' ? 'Tercero '.implode(' - ', array_filter([$criteria->thirdParty, $ledger->thirdPartyName])) : 'Todos los terceros',
            $accounts,
            'Del '.self::date($criteria->dateFrom).' al '.self::date($criteria->dateTo),
            $criteria->costCenter !== '' ? 'Centro de costo '.$criteria->costCenter : '',
        ]));
    }

    public function build(): Spreadsheet
    {
        $rows = [ListingSpreadsheet::row(['', '', '', '', '', '', 'Saldo inicial', '', '', '', '', '', AuxiliarTerceroCuentaResult::exported($this->ledger->openingBalance)], ListingSpreadsheet::SUBTOTAL)];
        foreach ($this->ledger->entries as $entry) {
            $rows[] = ListingSpreadsheet::row([
                $entry->date,
                $entry->voucherTypeName,
                $entry->voucherNumber,
                $entry->costCenter,
                $entry->account,
                $entry->accountName,
                $entry->detail,
                $entry->thirdParty,
                $entry->thirdPartyName,
                AuxiliarTerceroCuentaResult::exported($entry->balanceBefore),
                $entry->debit,
                $entry->credit,
                AuxiliarTerceroCuentaResult::exported($entry->balanceAfter),
            ]);
        }
        $totals = $this->ledger->exportedTotals();
        $count = count($this->ledger->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Auxiliar por tercero y cuenta',
            self::filterLabel($this->criteria, $this->ledger),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTALES (1 MOVIMIENTO)' : "TOTALES ({$count} MOVIMIENTOS)", 'values' => [
                9 => $totals['opening_balance'],
                10 => $totals['total_debits'],
                11 => $totals['total_credits'],
                12 => $totals['closing_balance'],
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Auxiliar tercero cuenta',
            subject: 'Contabilidad',
        ))->build();
    }

    private static function date(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

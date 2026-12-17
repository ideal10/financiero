<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Auxiliar por cuenta y tercero, in the interface palette
 * (ListingSpreadsheet): the accounts, the third party, the cost center and
 * the period on top, then each account as a band over its third parties
 * (opening balance, debits, credits and balance) with the account's
 * subtotal, and the totals of the report at the bottom. The amounts go
 * rounded to cents, as the legacy screen handed them to its exports.
 *
 *     $spreadsheet = (new AuxiliarCuentaTerceroSpreadsheet($issuer, $criteria, $result, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class AuxiliarCuentaTerceroSpreadsheet
{
    public const string FILE_NAME = 'auxiliar_cuenta_tercero.xlsx';

    private const array COLUMNS = [
        ['title' => 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Tercero', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre tercero', 'width' => 40],
        ['title' => 'Saldo inicial', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Débitos', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Créditos', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private AuxiliarCuentaTerceroCriteria $criteria,
        private AuxiliarCuentaTerceroResult $report,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    /**
     * The filters as the Excel and the PDF print them, e.g. "Cuentas 1105 a
     * 1110 · Del 01/03/2026 al 31/03/2026 · Tercero 1001 · Con consolidación".
     */
    public static function filterLabel(AuxiliarCuentaTerceroCriteria $criteria): string
    {
        return implode('   ·   ', array_filter([
            self::accountsLabel($criteria),
            'Del '.self::date($criteria->dateFrom).' al '.self::date($criteria->dateTo),
            $criteria->thirdParty !== '' ? 'Tercero '.$criteria->thirdParty : '',
            $criteria->costCenter !== '' ? 'Centro de costo '.$criteria->costCenter : '',
            $criteria->consolidated ? 'Con consolidación' : '',
        ]));
    }

    /**
     * "Cuenta 1105", "Cuentas 1105 a 1110" or "Todas las cuentas".
     */
    public static function accountsLabel(AuxiliarCuentaTerceroCriteria $criteria): string
    {
        return match (true) {
            $criteria->accountFrom === '' && $criteria->accountTo === '' => 'Todas las cuentas',
            $criteria->accountFrom === $criteria->accountTo => 'Cuenta '.$criteria->accountFrom,
            default => 'Cuentas '.($criteria->accountFrom !== '' ? $criteria->accountFrom : 'desde el inicio').' a '.$criteria->accountTo,
        };
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        foreach ($this->report->byAccount() as $group) {
            $rows[] = ListingSpreadsheet::row(["{$group['account']} - {$group['account_name']}"], ListingSpreadsheet::GROUP);
            foreach ($group['lines'] as $line) {
                $rows[] = ListingSpreadsheet::row([
                    $line->account,
                    $line->thirdParty,
                    $line->thirdPartyName,
                    AuxiliarCuentaTerceroResult::exportedLineAmount($line->openingBalance),
                    AuxiliarCuentaTerceroResult::exportedLineAmount($line->debits),
                    AuxiliarCuentaTerceroResult::exportedLineAmount($line->credits),
                    AuxiliarCuentaTerceroResult::exportedLineAmount($line->closingBalance),
                ]);
            }
            $rows[] = ListingSpreadsheet::row(['', '', 'Total cuenta '.$group['account'], $group['opening_balance'], $group['debits'], $group['credits'], $group['closing_balance']], ListingSpreadsheet::SUBTOTAL);
        }
        $totals = $this->report->exportedTotals();

        return (new ListingSpreadsheet(
            $this->issuer,
            'Auxiliar por cuenta y tercero',
            self::filterLabel($this->criteria),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTALES', 'values' => [
                3 => $totals['opening_balance'],
                4 => $totals['debits'],
                5 => $totals['credits'],
                6 => $totals['closing_balance'],
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Auxiliar cuenta tercero',
            subject: 'Contabilidad',
        ))->build();
    }

    private static function date(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

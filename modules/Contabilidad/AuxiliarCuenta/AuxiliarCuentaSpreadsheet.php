<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The account ledger's Excel in the interface palette (ListingSpreadsheet),
 * with the data of the two layouts the legacy screen exported:
 *
 * - build(), "Exportar Excel": one row per entry with the voucher, cost
 *   center, third party, detail and the running balance, and the opening
 *   balance, debits, credits and closing balance in the totals row;
 * - buildDetailed(), "Exportar Excel Ant": every column, the account and the
 *   third party with their names, and the debit and credit totals.
 *
 * The account, the period and the screen's options go in the filters line.
 * The running balances and totals go with the 14 significant digits the
 * legacy screen handed to its exports (AuxiliarCuentaResult::exported()).
 *
 *     $spreadsheet = (new AuxiliarCuentaSpreadsheet($issuer, $criteria, $ledger, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class AuxiliarCuentaSpreadsheet
{
    public const string FILE_NAME = 'auxiliar_cuenta.xlsx';

    public const string DETAILED_FILE_NAME = 'auxiliar_cuenta_detallado.xlsx';

    private const string TITLE = 'Auxiliar por cuenta';

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private AuxiliarCuentaCriteria $criteria,
        private AuxiliarCuentaResult $ledger,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Tipo comprobante', 'width' => 20],
            ['title' => 'No. comprobante', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'CC', 'width' => 6, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre tercero', 'width' => 28],
            ['title' => 'Detalle', 'width' => 40],
            ['title' => 'Saldo anterior', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Débito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Crédito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Nuevo saldo', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ];
        $rows = array_map(fn (AuxiliarCuentaEntry $entry): array => ListingSpreadsheet::row([
            $entry->date,
            $entry->voucherTypeName,
            $entry->voucherNumber,
            $entry->costCenter,
            $entry->thirdParty,
            $entry->thirdPartyName,
            $entry->detail,
            AuxiliarCuentaResult::exported($entry->balanceBefore),
            $entry->debit,
            $entry->credit,
            AuxiliarCuentaResult::exported($entry->balanceAfter),
        ]), $this->ledger->entries);
        $totals = $this->ledger->exportedTotals();

        return $this->listing($columns, $rows, [
            'label' => 'TOTALES',
            'values' => [7 => $totals['opening_balance'], 8 => $totals['total_debits'], 9 => $totals['total_credits'], 10 => $totals['closing_balance']],
        ], 'Auxiliar');
    }

    public function buildDetailed(): Spreadsheet
    {
        $rows = array_map(fn (AuxiliarCuentaEntry $entry): array => ListingSpreadsheet::row(self::detailedCells($entry)), $this->ledger->entries);

        return $this->listing(self::detailedColumns(), $rows, [
            'label' => 'TOTALES',
            'values' => [10 => AuxiliarCuentaResult::exported($this->ledger->totalDebits), 11 => AuxiliarCuentaResult::exported($this->ledger->totalCredits)],
        ], 'Auxiliar detallado');
    }

    /**
     * The columns of the detailed layout, which the Auxiliar de varias
     * cuentas Excel shares.
     *
     * @return list<array{title: string, width: int, type?: string}>
     */
    public static function detailedColumns(): array
    {
        return [
            ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Tipo comprobante', 'width' => 20],
            ['title' => 'No. comprobante', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'CC', 'width' => 6, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cuenta', 'width' => 13, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre cuenta', 'width' => 26],
            ['title' => 'Tercero', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre tercero', 'width' => 26],
            ['title' => 'Detalle', 'width' => 36],
            ['title' => 'Saldo anterior', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Débitos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Créditos', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Saldo final', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ];
    }

    /**
     * @return list<string|float>
     */
    public static function detailedCells(AuxiliarCuentaEntry $entry): array
    {
        return [
            $entry->date,
            $entry->voucherTypeName,
            $entry->voucherNumber,
            $entry->costCenter,
            $entry->account,
            $entry->accountName,
            $entry->thirdParty,
            $entry->thirdPartyName,
            $entry->detail,
            AuxiliarCuentaResult::exported($entry->balanceBefore),
            $entry->debit,
            $entry->credit,
            AuxiliarCuentaResult::exported($entry->balanceAfter),
        ];
    }

    /**
     * The account, the period, the cost center and the options checked.
     */
    public function filterLabel(): string
    {
        $parts = [trim("Cuenta {$this->ledger->account} - {$this->ledger->accountName}", ' -')];
        $parts[] = 'Del '.self::displayDate($this->criteria->dateFrom).' al '.self::displayDate($this->criteria->dateTo);
        if ($this->criteria->costCenter !== '') {
            $parts[] = 'CC '.$this->criteria->costCenter;
        }
        $options = array_keys(array_filter([
            'Resumido' => $this->criteria->summarized,
            'Sin reversión' => $this->criteria->withoutReversals,
            'Consolidado' => $this->criteria->consolidated,
            'Con cierre' => $this->criteria->includeClosing,
        ]));
        if ($options !== []) {
            $parts[] = implode(', ', $options);
        }

        return implode('   ·   ', $parts);
    }

    public static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }

    /**
     * @param  list<array{title: string, width: int, type?: string}>  $columns
     * @param  list<array{cells: list<string|int|float|null>, kind: string}>  $rows
     * @param  array{label: string, values: array<int, float>}  $totals
     */
    private function listing(array $columns, array $rows, array $totals, string $sheetName): Spreadsheet
    {
        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: $totals,
            logoPath: $this->logoPath,
            sheetName: $sheetName,
            subject: 'Contabilidad',
        ))->build();
    }
}

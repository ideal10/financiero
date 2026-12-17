<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentas;

use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerEntry;
use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerResult;
use Modules\Contabilidad\AuxiliarCuenta\AccountLedgerSpreadsheet;
use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Auxiliar de varias cuentas in the interface palette
 * (ListingSpreadsheet): the columns of the legacy export
 * (cont-auxiliarcuentaexcel.php, the account ledger's detailed layout), with
 * a band for each account over its entries, a subtotal row with its debits,
 * credits and final balance, and the debit and credit totals of every
 * account at the bottom, as the screen shows them.
 *
 *     $spreadsheet = (new AccountRangeLedgerSpreadsheet($issuer, $criteria, $result, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class AccountRangeLedgerSpreadsheet
{
    public const string FILE_NAME = 'auxiliar_cuentas.xlsx';

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private AccountRangeLedgerCriteria $criteria,
        private AccountRangeLedgerResult $result,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        foreach ($this->result->accounts as $account) {
            $rows[] = ListingSpreadsheet::row([trim("{$account->account} - {$account->name}", ' -')], ListingSpreadsheet::GROUP);
            foreach ($account->entries as $entry) {
                $rows[] = ListingSpreadsheet::row(AccountLedgerSpreadsheet::detailedCells($entry));
            }
            $last = $account->entries[array_key_last($account->entries) ?? 0] ?? null;
            $rows[] = ListingSpreadsheet::row([
                '', '', '', '', $account->account, '', '', '', 'Total cuenta', null,
                array_sum(array_map(fn (AccountLedgerEntry $entry): float => $entry->debit, $account->entries)),
                array_sum(array_map(fn (AccountLedgerEntry $entry): float => $entry->credit, $account->entries)),
                $last === null ? null : AccountLedgerResult::exported($last->balanceAfter),
            ], ListingSpreadsheet::SUBTOTAL);
        }

        $count = count($this->result->accounts);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Auxiliar de varias cuentas',
            $this->filterLabel(),
            AccountLedgerSpreadsheet::detailedColumns(),
            $rows,
            $this->generatedAt,
            totals: [
                'label' => $count === 1 ? 'TOTAL 1 CUENTA' : "TOTAL {$count} CUENTAS",
                'values' => [10 => $this->result->totalDebits, 11 => $this->result->totalCredits],
            ],
            logoPath: $this->logoPath,
            sheetName: 'Auxiliar',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * The account range, the period, the cost center and the options checked.
     */
    public function filterLabel(): string
    {
        $parts = [$this->criteria->accountFrom === ''
            ? "Cuentas hasta {$this->criteria->accountTo}"
            : "Cuentas de {$this->criteria->accountFrom} a {$this->criteria->accountTo}"];
        $parts[] = 'Del '.AccountLedgerSpreadsheet::displayDate($this->criteria->dateFrom).' al '.AccountLedgerSpreadsheet::displayDate($this->criteria->dateTo);
        if ($this->criteria->costCenter !== '') {
            $parts[] = 'CC '.$this->criteria->costCenter;
        }
        $options = array_keys(array_filter([
            'Resumido' => $this->criteria->summarized,
            'Sin reversión' => $this->criteria->withoutReversals,
            'Consolidado' => $this->criteria->consolidated,
        ]));
        if ($options !== []) {
            $parts[] = implode(', ', $options);
        }

        return implode('   ·   ', $parts);
    }
}

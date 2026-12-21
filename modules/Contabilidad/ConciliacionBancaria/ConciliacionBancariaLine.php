<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

/**
 * One bank account (a 1110 detail account) on the Informe Conciliación
 * report: the bank statement balance, the calculated statement balance and
 * their difference as the period's reconciliation shows them, the
 * book balance up to the end of the period and the uploaded bank statement
 * file, if any.
 */
final readonly class ConciliacionBancariaLine
{
    public function __construct(
        public string $account,
        public string $bankName,
        public float $statementBalance,
        public float $calculatedBalance,
        public float $difference,
        public float $bookBalance,
        public ConciliacionBancariaStatus $status,
        public string $statementFile = '',
    ) {
    }

    /**
     * Works the line out from the account's reconciliation as the
     * Conciliación bancaria screen shows it on opening (the double click):
     *
     * - the statement balance, the calculated one and the difference are the
     *   worksheet's, worked out now from the vouchers and the ones checked,
     *   so the difference keeps its sign and counts as zero only from 0 up to
     *   one peso, like on that screen;
     * - with no reconciliation, both balances and the difference show zero
     *   and the account is "Sin Conciliar";
     * - with one, any difference is "En Proceso"; no difference is
     *   "Conciliado" when the statement balance is not zero, or when the
     *   calculated balance and the book balance are zero too; otherwise it
     *   stays "Sin Conciliar", as the legacy report did.
     *
     * @param  ConciliacionWorksheet|null  $worksheet  the reconciliation of the period, null with none saved (`conciliacion_cab`)
     * @param  float  $bookBalance  the book balance up to the end of the period, rounded to cents
     */
    public static function compute(
        string $account,
        string $bankName,
        ?ConciliacionWorksheet $worksheet,
        float $bookBalance,
        string $statementFile = '',
    ): self {
        if ($worksheet === null) {
            return new self($account, $bankName, 0.0, 0.0, 0.0, $bookBalance, ConciliacionBancariaStatus::NotReconciled, $statementFile);
        }

        $statement = $worksheet->statementBalance;
        $calculated = round($worksheet->calculatedStatementBalance, 2);
        $difference = round($worksheet->difference, 2);

        $status = ConciliacionBancariaStatus::NotReconciled;
        if ($difference != 0.0) {
            $status = ConciliacionBancariaStatus::InProgress;
        } elseif ($statement != 0.0 || ($calculated == 0.0 && $bookBalance == 0.0)) {
            $status = ConciliacionBancariaStatus::Reconciled;
        }

        return new self($account, $bankName, $statement, $calculated, $difference, $bookBalance, $status, $statementFile);
    }

    /**
     * A row of the screen, as it posts its rows back for the PDF and the
     * Excel (the legacy screen posted what it showed, too). Amounts that are
     * not numbers count as zero, and an unknown status as "Sin Conciliar".
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $amount = fn (string $key): float => is_numeric($input[$key] ?? null) ? (float) $input[$key] : 0.0;

        return new self(
            $text('account'),
            $text('bank_name'),
            $amount('statement_balance'),
            $amount('calculated_balance'),
            $amount('difference'),
            $amount('book_balance'),
            ConciliacionBancariaStatus::tryFrom($text('status')) ?? ConciliacionBancariaStatus::NotReconciled,
        );
    }

    /**
     * An amount as the legacy screen, PDF and Excel printed it: "$1.234,56".
     */
    public static function money(float $amount): string
    {
        return '$'.number_format($amount, 2, ',', '.');
    }

    /**
     * @return array{account: string, bank_name: string, statement_balance: float, calculated_balance: float, difference: float, book_balance: float, status: string, status_label: string, statement_file: string}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'bank_name' => $this->bankName,
            'statement_balance' => $this->statementBalance,
            'calculated_balance' => $this->calculatedBalance,
            'difference' => $this->difference,
            'book_balance' => $this->bookBalance,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'statement_file' => $this->statementFile,
        ];
    }
}

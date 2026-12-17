<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

/**
 * One bank account (a 1110 detail account) on the Informe Conciliación
 * report: the bank statement balance and the calculated statement balance of
 * the period's reconciliation (`conciliacion_cab`), their difference, the
 * book balance up to the end of the period and the uploaded bank statement
 * file, if any.
 */
final readonly class ConciliacionBancariaLine
{
    /**
     * A difference up to this many pesos counts as none.
     */
    private const float TOLERANCE = 1.0;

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
     * Works the line out as the legacy screen did:
     *
     * - the statement balance is rounded to cents; the calculated one is not;
     * - the difference is their absolute difference, rounded to cents, and
     *   counts as zero up to one peso;
     * - with no reconciliation, the calculated balance shows zero and the
     *   account is "Sin Conciliar";
     * - with one, a difference over one peso is "En Proceso"; no difference
     *   is "Conciliado" when the statement balance is not zero, or when the
     *   calculated balance and the book balance are zero too; otherwise it
     *   stays "Sin Conciliar".
     *
     * @param  float|null  $statementBalance  `conciliacion_cab.extractobanc`, null with no reconciliation
     * @param  float|null  $calculatedBalance  `conciliacion_cab.extractocalc`, null with no reconciliation
     * @param  float  $bookBalance  the book balance up to the end of the period, rounded to cents
     */
    public static function compute(
        string $account,
        string $bankName,
        ?float $statementBalance,
        ?float $calculatedBalance,
        float $bookBalance,
        string $statementFile = '',
    ): self {
        $hasReconciliation = $calculatedBalance !== null;
        $statement = round($statementBalance ?? 0.0, 2);
        $calculated = $calculatedBalance ?? 0.0;
        $difference = abs(round($statement - $calculated, 2));
        if ($difference <= self::TOLERANCE) {
            $difference = 0.0;
        }

        $status = ConciliacionBancariaStatus::NotReconciled;
        if ($hasReconciliation) {
            if ($difference > self::TOLERANCE) {
                $status = ConciliacionBancariaStatus::InProgress;
            } elseif ($statement != 0.0 || ($calculated == 0.0 && $bookBalance == 0.0)) {
                $status = ConciliacionBancariaStatus::Reconciled;
            }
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

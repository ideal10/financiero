<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

/**
 * An account ledger: the opening balance, the entries of the period in date
 * order and the totals.
 */
final readonly class AuxiliarCuentaResult
{
    /** Significant digits PHP kept when the legacy screen wrote a float into a hidden field. */
    private const int LEGACY_PRECISION = 14;

    /**
     * @param  list<AuxiliarCuentaEntry>  $entries
     */
    public function __construct(
        public string $account,
        public string $accountName,
        public float $openingBalance,
        public array $entries,
        public float $totalDebits,
        public float $totalCredits,
        public float $closingBalance,
    ) {
    }

    /**
     * @return array{account: string, account_name: string, opening_balance: float, entries: list<array<string, mixed>>, total_debits: float, total_credits: float, closing_balance: float}
     */
    public function toArray(): array
    {
        return [
            'account' => $this->account,
            'account_name' => $this->accountName,
            'opening_balance' => $this->openingBalance,
            'entries' => array_map(fn (AuxiliarCuentaEntry $entry): array => $entry->toArray(), $this->entries),
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
            'closing_balance' => $this->closingBalance,
        ];
    }

    /**
     * The totals as the legacy screen handed them to the PDF and the Excel:
     * written into hidden fields with 14 significant digits.
     *
     * @return array{opening_balance: float, total_debits: float, total_credits: float, closing_balance: float}
     */
    public function exportedTotals(): array
    {
        return [
            'opening_balance' => self::exported($this->openingBalance),
            'total_debits' => self::exported($this->totalDebits),
            'total_credits' => self::exported($this->totalCredits),
            'closing_balance' => self::exported($this->closingBalance),
        ];
    }

    /**
     * A computed amount as the legacy screen handed it to the exports.
     */
    public static function exported(float $amount): float
    {
        return (float) sprintf('%.'.self::LEGACY_PRECISION.'G', $amount);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

/**
 * The Auxiliar por Cuenta / Tercero report: one line per account and third
 * party, in account order, and the totals over every line.
 */
final readonly class AuxiliarCuentaTerceroResult
{
    /** Significant digits PHP kept when the legacy screen wrote a float into a hidden field. */
    private const int LEGACY_PRECISION = 14;

    /**
     * @param  list<AuxiliarCuentaTerceroLine>  $lines
     */
    public function __construct(
        public array $lines,
        public float $totalOpeningBalance,
        public float $totalDebits,
        public float $totalCredits,
        public float $totalClosingBalance,
    ) {
    }

    /**
     * @return array{lines: list<array<string, mixed>>, total_opening_balance: float, total_debits: float, total_credits: float, total_closing_balance: float}
     */
    public function toArray(): array
    {
        return [
            'lines' => array_map(fn (AuxiliarCuentaTerceroLine $line): array => $line->toArray(), $this->lines),
            'total_opening_balance' => $this->totalOpeningBalance,
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
            'total_closing_balance' => $this->totalClosingBalance,
        ];
    }

    /**
     * The lines under their account, in report order, with each account's
     * sums of the amounts as exported (exportedLineAmount()), for the Excel
     * and the PDF that band and subtotal them.
     *
     * @return list<array{account: string, account_name: string, lines: list<AuxiliarCuentaTerceroLine>, opening_balance: float, debits: float, credits: float, closing_balance: float}>
     */
    public function byAccount(): array
    {
        $groups = [];
        $current = -1;
        foreach ($this->lines as $line) {
            if ($current < 0 || $groups[$current]['account'] !== $line->account) {
                $groups[] = ['account' => $line->account, 'account_name' => $line->accountName, 'lines' => [], 'opening_balance' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'closing_balance' => 0.0];
                $current++;
            }
            $groups[$current]['lines'][] = $line;
            $groups[$current]['opening_balance'] += self::exportedLineAmount($line->openingBalance);
            $groups[$current]['debits'] += self::exportedLineAmount($line->debits);
            $groups[$current]['credits'] += self::exportedLineAmount($line->credits);
            $groups[$current]['closing_balance'] += self::exportedLineAmount($line->closingBalance);
        }

        return array_map(fn (array $group): array => [
            ...$group,
            'opening_balance' => round($group['opening_balance'], 2),
            'debits' => round($group['debits'], 2),
            'credits' => round($group['credits'], 2),
            'closing_balance' => round($group['closing_balance'], 2),
        ], $groups);
    }

    /**
     * The totals as the legacy screen handed them to the PDF: written into
     * hidden fields with 14 significant digits.
     *
     * @return array{opening_balance: float, debits: float, credits: float, closing_balance: float}
     */
    public function exportedTotals(): array
    {
        return [
            'opening_balance' => self::exported($this->totalOpeningBalance),
            'debits' => self::exported($this->totalDebits),
            'credits' => self::exported($this->totalCredits),
            'closing_balance' => self::exported($this->totalClosingBalance),
        ];
    }

    /**
     * A line amount as the legacy screen handed it to the PDF and the Excel:
     * rounded to cents, then written with 14 significant digits.
     */
    public static function exportedLineAmount(float $amount): float
    {
        return self::exported(round($amount, 2));
    }

    private static function exported(float $amount): float
    {
        return (float) sprintf('%.'.self::LEGACY_PRECISION.'G', $amount);
    }
}

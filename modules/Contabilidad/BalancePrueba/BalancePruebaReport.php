<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

/**
 * The trial balance (balance de prueba) as a balance screen shows it: the
 * account range and period it covers, the optional cost center, one line
 * per account and the column totals.
 */
final readonly class BalancePruebaReport
{
    /**
     * @param  list<BalancePruebaLine>  $lines
     */
    public function __construct(
        public string $accountFrom,
        public string $accountTo,
        public string $dateFrom,
        public string $dateTo,
        public string $costCenter,
        public array $lines,
        public float $totalOpeningBalance,
        public float $totalDebits,
        public float $totalCredits,
        public float $totalClosingBalance,
    ) {
    }

    /**
     * The report posted to pdfbalance.php by the balance screens (their form
     * fields are the legacy contract and keep their names).
     *
     * @param  array<string, mixed>  $post
     * @param  string  $costCenter  the name of the cost center in $post['cc'],
     *                              or '' when the report covers all of them
     */
    public static function fromRequest(array $post, string $costCenter = ''): self
    {
        $text = fn (mixed $value): string => trim(is_scalar($value) ? (string) $value : '');
        $column = fn (string $field): array => is_array($post[$field] ?? null) ? array_values($post[$field]) : [];

        $names = $column('dncuentas');
        $openingBalances = $column('dsaldoant');
        $debits = $column('ddebitos');
        $credits = $column('dcreditos');
        $closingBalances = $column('dsaldo');

        $lines = [];
        foreach ($column('dcuentas') as $index => $code) {
            $lines[] = new BalancePruebaLine(
                $text($code),
                $text($names[$index] ?? ''),
                self::amount($text($openingBalances[$index] ?? '')),
                self::amount($text($debits[$index] ?? '')),
                self::amount($text($credits[$index] ?? '')),
                self::amount($text($closingBalances[$index] ?? '')),
            );
        }

        return new self(
            $text($post['cuenta1'] ?? ''),
            $text($post['cuenta2'] ?? ''),
            $text($post['fecha'] ?? ''),
            $text($post['fecha2'] ?? ''),
            trim($costCenter),
            $lines,
            self::amount($text($post['tsaldoant'] ?? '')),
            self::amount($text($post['tdebito'] ?? '')),
            self::amount($text($post['tcredito'] ?? '')),
            self::amount($text($post['tsaldofinal'] ?? '')),
        );
    }

    /**
     * The report of a computed trial balance, with the totals as the legacy
     * screen handed them to its exports (see BalancePruebaResult::exportedTotals()).
     *
     * @param  string  $dateFrom  as the report shows it (dd/mm/yyyy)
     * @param  string  $dateTo  as the report shows it (dd/mm/yyyy)
     */
    public static function fromResult(BalancePruebaResult $result, string $accountFrom, string $accountTo, string $dateFrom, string $dateTo, string $costCenter = ''): self
    {
        $totals = $result->exportedTotals();

        return new self(
            trim($accountFrom),
            trim($accountTo),
            $dateFrom,
            $dateTo,
            trim($costCenter),
            $result->lines,
            $totals['opening_balance'],
            $totals['debits'],
            $totals['credits'],
            $totals['closing_balance'],
        );
    }

    /**
     * "from - to", one end alone when the other is missing, or "Todas".
     */
    public function accountRange(): string
    {
        $ends = array_filter([$this->accountFrom, $this->accountTo], fn (string $end): bool => $end !== '');

        return $ends === [] ? 'Todas' : implode(' - ', array_unique($ends));
    }

    /**
     * Some balance screens post the amounts formatted as they show them
     * ("1.234,56": dots for thousands, comma for decimals) and others as
     * plain numbers ("1234.56"); anything else reads as zero.
     */
    private static function amount(string $value): float
    {
        $plain = str_contains($value, ',') ? str_replace(['.', ','], ['', '.'], $value) : $value;

        return is_numeric($plain) ? (float) $plain : 0.0;
    }
}

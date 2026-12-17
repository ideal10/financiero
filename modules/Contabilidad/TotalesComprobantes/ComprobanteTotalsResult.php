<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TotalesComprobantes;

/**
 * The vouchers of the Comprobantes incompletos or completos report and its
 * totals, added up in the order the legacy screen listed the rows. The
 * complete vouchers report has no header totals: they stay at zero.
 */
final readonly class ComprobanteTotalsResult
{
    /**
     * @param  list<ComprobanteTotalsEntry>  $entries
     */
    public function __construct(
        public array $entries,
        public float $headerDebit,
        public float $headerCredit,
        public float $lineDebit,
        public float $lineCredit,
    ) {
    }

    /**
     * The report for the screen, the totals also as the legacy screen
     * printed them ("{key}_formato").
     *
     * @return array{entries: list<array<string, mixed>>, header_debit: float, header_credit: float, line_debit: float, line_credit: float, header_debit_formato: string, header_credit_formato: string, line_debit_formato: string, line_credit_formato: string}
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(fn (ComprobanteTotalsEntry $entry): array => $entry->toArray(), $this->entries),
            'header_debit' => $this->headerDebit,
            'header_credit' => $this->headerCredit,
            'line_debit' => $this->lineDebit,
            'line_credit' => $this->lineCredit,
            'header_debit_formato' => number_format($this->headerDebit, 2),
            'header_credit_formato' => number_format($this->headerCredit, 2),
            'line_debit_formato' => number_format($this->lineDebit, 2),
            'line_credit_formato' => number_format($this->lineCredit, 2),
        ];
    }
}

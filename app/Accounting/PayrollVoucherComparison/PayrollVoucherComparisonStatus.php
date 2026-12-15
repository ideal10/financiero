<?php

declare(strict_types=1);

namespace App\Accounting\PayrollVoucherComparison;

/**
 * The colour a row of the Comparar liquidación de nómina and egreso de nómina
 * - contabilidad reports takes, as the legacy screens painted it.
 */
enum PayrollVoucherComparisonStatus: string
{
    /** The document and the voucher agree. */
    case Matching = '';

    /** Diferencias: they differ by a cent or more (the legacy yellow). */
    case Difference = 'difference';

    /** Sin causación contable: they differ but the voucher says it needs no posting (the legacy green). */
    case NoPostingRequired = 'no_posting_required';

    /** What the voucher concept of a document that needs no posting starts with. */
    public const string NO_POSTING_CONCEPT = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE';

    /**
     * The legacy rule, the same in the three sources: a difference of cents
     * or more is "sin causación contable" when the voucher concept (not the
     * concept the screen prints, which may carry the third party) starts with
     * the text, and Diferencias otherwise.
     */
    public static function resolve(float $difference, string $voucherConcept): self
    {
        if (round($difference, 2) == 0) {
            return self::Matching;
        }

        return str_starts_with($voucherConcept, self::NO_POSTING_CONCEPT) ? self::NoPostingRequired : self::Difference;
    }

    /**
     * The label of the status in the legend and the Excel, blank for the rows that match.
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'Diferencias',
            self::NoPostingRequired => 'Sin causación contable',
        };
    }

    /**
     * The colour of the status in the legend and the rows (css/style.css).
     */
    public function colour(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'amber',
            self::NoPostingRequired => 'teal',
        };
    }
}

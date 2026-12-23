<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

/**
 * A saved internal income (or transfer) settlement as its PDF prints it:
 * the header of `tesosinrecaudos` / `tesorecaudotransferencialiquidar` and
 * its income lines.
 */
final readonly class LiquidacionDetail
{
    /** Annulled (`estado` N): printed under the "anulado" watermark. */
    public const string ANNULLED = 'N';

    /** Reversed (`estado` R): printed under the "reversado" watermark. */
    public const string REVERSED = 'R';

    /**
     * @param  string  $date  d/m/Y
     * @param  string  $paymentMethod  CSF or SSF
     * @param  list<array{code: string, name: string, value: float}>  $lines
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $status,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $paymentMethod,
        public float $total,
        public array $lines,
    ) {
    }
}

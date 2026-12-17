<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

/**
 * The Movimientos por Periodo report: the voucher lines of the period in
 * date order and the totals.
 */
final readonly class MovimientosPeriodoResult
{
    /** Significant digits PHP kept when the legacy screen wrote a float into a hidden field. */
    private const int LEGACY_PRECISION = 14;

    /**
     * @param  list<MovimientosPeriodoEntry>  $entries
     */
    public function __construct(
        public array $entries,
        public float $totalDebits,
        public float $totalCredits,
    ) {
    }

    /**
     * @return array{entries: list<array<string, mixed>>, total_debits: float, total_credits: float}
     */
    public function toArray(): array
    {
        return [
            'entries' => array_map(fn (MovimientosPeriodoEntry $entry): array => $entry->toArray(), $this->entries),
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
        ];
    }

    /**
     * The totals as the legacy screen handed them to the PDF: written into
     * hidden fields with 14 significant digits.
     *
     * @return array{total_debits: float, total_credits: float}
     */
    public function exportedTotals(): array
    {
        return [
            'total_debits' => self::exported($this->totalDebits),
            'total_credits' => self::exported($this->totalCredits),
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

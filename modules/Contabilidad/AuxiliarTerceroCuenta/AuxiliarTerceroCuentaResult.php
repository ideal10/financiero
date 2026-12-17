<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTerceroCuenta;

/**
 * The Auxiliar por Tercero x Cuenta report: the third party, the opening
 * balance, the voucher lines of the period in date order and the totals.
 */
final readonly class AuxiliarTerceroCuentaResult
{
    /** Significant digits PHP kept when the legacy screen wrote a float into a hidden field. */
    private const int LEGACY_PRECISION = 14;

    /**
     * @param  list<AuxiliarTerceroCuentaEntry>  $entries
     */
    public function __construct(
        public string $thirdParty,
        public string $thirdPartyName,
        public float $openingBalance,
        public array $entries,
        public float $totalDebits,
        public float $totalCredits,
        public float $closingBalance,
    ) {
    }

    /**
     * @return array{third_party: string, third_party_name: string, opening_balance: float, entries: list<array<string, mixed>>, total_debits: float, total_credits: float, closing_balance: float}
     */
    public function toArray(): array
    {
        return [
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'opening_balance' => $this->openingBalance,
            'entries' => array_map(fn (AuxiliarTerceroCuentaEntry $entry): array => $entry->toArray(), $this->entries),
            'total_debits' => $this->totalDebits,
            'total_credits' => $this->totalCredits,
            'closing_balance' => $this->closingBalance,
        ];
    }

    /**
     * The totals as the legacy screen handed them to the Excel: written into
     * hidden fields with 14 significant digits.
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

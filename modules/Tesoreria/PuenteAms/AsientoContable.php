<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use Closure;

/**
 * A booking checked and built, with nothing written yet: a dry run ends here
 * (RegistroContable::book()).
 */
final readonly class AsientoContable
{
    /**
     * @param  list<array{account: string, debit: float|string, credit: float|string}>  $lines  they may have more keys
     * @param  float  $amount  what the document is worth, for the comparison with AMS
     * @param  string  $date  the voucher's, Y-m-d
     * @param  Closure(): array<string, mixed>  $write  writes it in the open transaction and returns what AMS keeps of it (`id_recibos`, or `tipo_comp` and `numerotipo`)
     */
    public function __construct(
        private array $lines,
        public float $amount,
        public string $date,
        public Closure $write,
    ) {
    }

    /**
     * @return list<array{account: string, debit: string, credit: string}>
     */
    public function entries(): array
    {
        return array_map(fn (array $line): array => [
            'account' => $line['account'],
            'debit' => self::decimal($line['debit']),
            'credit' => self::decimal($line['credit']),
        ], $this->lines);
    }

    /** Whole pesos without decimals, as the contract writes them. */
    private static function decimal(float|string $amount): string
    {
        return preg_replace('/\.00$/', '', sprintf('%.2F', (float) $amount)) ?? '';
    }
}

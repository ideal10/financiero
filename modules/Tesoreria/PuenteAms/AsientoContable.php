<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Money\Cents;
use Closure;

/**
 * A booking checked and built, with nothing written yet: a dry run ends here
 * (RegistroContable::book()). Amounts are cents.
 */
final readonly class AsientoContable
{
    /**
     * @param  list<array{account: string, debit: int, credit: int}>  $lines  they may have more keys
     * @param  int  $amount  what the document is worth, for the comparison with AMS
     * @param  string  $date  the voucher's, Y-m-d
     * @param  Closure(): array<string, mixed>  $write  writes it in the open transaction and returns what AMS keeps of it (`id_recibos`, or `tipo_comp` and `numerotipo`)
     */
    public function __construct(
        private array $lines,
        public int $amount,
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
            'debit' => Cents::toString($line['debit']),
            'credit' => Cents::toString($line['credit']),
        ], $this->lines);
    }
}

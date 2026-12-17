<?php

declare(strict_types=1);

namespace Modules\Contabilidad\BalancePrueba;

use InvalidArgumentException;

/**
 * What a trial balance covers, as the Balance de Prueba screen asks for it:
 * the account level, the period, the account range, the cost centers and
 * the Cierre and Sin reversión options. Where the ledgers come from
 * (the entity, the aggregate or an external entity) is the caller's choice.
 */
final readonly class BalancePruebaCriteria
{
    /** The range a blank end stands for, as the legacy screen used it. */
    public const string FIRST_ACCOUNT = '1';

    public const string LAST_ACCOUNT = '99999999999';

    /**
     * @param  int  $level  the `nivelesctas.id_nivel` the accounts are grouped at
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<string>  $costCenters  empty for all of them
     * @param  bool  $includeClosing  whether the closing vouchers (type 13) of the period count
     * @param  bool  $withoutReversals  whether documents reversed in the period are left out
     */
    public function __construct(
        public int $level,
        public string $dateFrom,
        public string $dateTo,
        public string $accountFrom = '',
        public string $accountTo = '',
        public array $costCenters = [],
        public bool $includeClosing = false,
        public bool $withoutReversals = false,
    ) {
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                throw new InvalidArgumentException("Not a Y-m-d date: {$date}");
            }
        }
    }

    /**
     * The range the report covers: when either end is blank, every account
     * (the legacy screen replaced both ends then).
     *
     * @return array{0: string, 1: string}
     */
    public function accountRange(): array
    {
        return $this->accountFrom === '' || $this->accountTo === ''
            ? [self::FIRST_ACCOUNT, self::LAST_ACCOUNT]
            : [$this->accountFrom, $this->accountTo];
    }

    /**
     * The day before the period, the last day the opening balance covers.
     */
    public function dayBefore(): string
    {
        return date('Y-m-d', (int) strtotime($this->dateFrom.' -1 day'));
    }
}

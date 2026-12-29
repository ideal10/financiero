<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria;

/**
 * Where the two Contraloria balances differ. Both read the chart of accounts
 * `cuentas`, the opening voucher 102 and the movements since 2018, but each
 * legacy page filtered them its own way.
 */
final readonly class ReglasBalance
{
    /**
     * @param  list<int>  $periodExcluded  voucher types left out of the period's movements
     * @param  list<int>  $priorExcluded  voucher types left out of the movements before the period
     * @param  bool  $excludeOtherEntities  whether cost centers of other entities (`centrocosto.entidad = 'N'`)
     *                                      are left out of the opening balance (not of the period)
     * @param  bool  $amountsAsRead  whether the period's amounts and the opening voucher are taken as
     *                               read (one database) instead of added up in PHP
     * @param  bool  $repeatLastQuery  whether the movements before the period are added twice
     */
    private function __construct(
        public array $periodExcluded,
        public array $priorExcluded,
        public bool $excludeOtherEntities,
        public bool $amountsAsRead,
        public bool $repeatLastQuery,
    ) {
    }

    /**
     * cont-formatof01-agr-reg.php: closing vouchers (13) count, type 19 does
     * not, and the member databases are added up.
     */
    public static function formatoF01(): self
    {
        return new self([7, 19, 100, 101, 102, 103, 104], [7, 19, 100, 101, 102, 103, 104], true, false, false);
    }

    /**
     * cont-formatof01_balanceprueba.php: closing vouchers (13) are left out of
     * the period only. The page ran its last query a second time, so the
     * movements before the period count twice (the opening voucher does, when
     * there is no earlier period to read).
     */
    public static function anexo6(): self
    {
        return new self([7, 13, 100, 101, 102, 103], [7, 100, 101, 102, 103, 104], false, true, true);
    }
}

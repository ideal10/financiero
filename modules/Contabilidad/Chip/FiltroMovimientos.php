<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

/**
 * Which voucher lines one of the legacy balance queries added up. The CHIP
 * screens differ only in these choices.
 */
final readonly class FiltroMovimientos
{
    /**
     * @param  list<int>  $excludedTypes  voucher types left out
     * @param  string|null  $type  the only voucher type read (the opening one)
     * @param  list<string>  $excludedCostCenters  the centres of other entities (`centrocosto.entidad = 'N'`)
     * @param  bool  $withCostCenter  the legacy `centrocosto like '%%'`, which drops lines without one
     * @param  bool  $withAccount  the legacy `cuenta != ''`
     */
    public function __construct(
        public array $excludedTypes = [],
        public ?string $type = null,
        public ?string $from = null,
        public ?string $to = null,
        public array $excludedCostCenters = [],
        public bool $withCostCenter = true,
        public bool $withAccount = false,
    ) {
    }
}

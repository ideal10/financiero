<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

/**
 * Lo que se obliga de un rubro del RP, con las cuentas elegidas.
 */
final readonly class RubroObligado
{
    public function __construct(
        public RubroRp $rubro,
        public float $value,
        public string $debit,
        public string $credit,
    ) {
    }
}

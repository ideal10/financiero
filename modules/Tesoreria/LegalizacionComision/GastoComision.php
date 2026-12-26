<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

/**
 * Un gasto de la comisión: a quién se le pagó, por qué concepto y cuánto. La
 * cuenta la pone el servidor (LegalizacionComisionAsiento).
 */
final readonly class GastoComision
{
    public function __construct(
        public string $thirdParty,
        public string $thirdPartyName,
        public string $concept,
        public string $conceptName,
        public float $value,
    ) {
    }
}

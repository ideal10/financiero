<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

/**
 * Una línea de la distribución con lo que el servidor leyó para ella: la
 * etiqueta del ingreso y las cuentas de su concepto en la fecha.
 */
final readonly class LineaDistribucionConpes
{
    /**
     * @param  list<CuentaConpes>  $accounts
     */
    public function __construct(
        public string $movement,
        public string $income,
        public string $incomeLabel,
        public string $thirdParty,
        public string $costCenter,
        public float $value,
        public array $accounts,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

/**
 * Una cuenta del concepto contable de causación (módulo 4, tipo C) de un
 * ingreso SGP, con el porcentaje de la línea de `tesoingresos_det` que la
 * trajo. `debito` y `credito` son las marcas S/N de `conceptoscontables_det`:
 * al aumentar se debita la cuenta marcada en débito; al disminuir, la
 * marcada en crédito (las demás se acreditan).
 */
final readonly class CuentaConpes
{
    public function __construct(
        public string $account,
        public float $percentage,
        public bool $isDebit,
        public bool $isCredit,
    ) {
    }

    public function debitsOn(string $movement): bool
    {
        return $movement === 'D' ? $this->isCredit : $this->isDebit;
    }
}

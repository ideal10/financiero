<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * Un ingreso de la liquidación que cobra un recaudo de bienes y servicios
 * (`tesobienesservicios_det`): el valor sin IVA, el valor con IVA y el IVA.
 */
final readonly class IngresoLine
{
    public function __construct(
        public string $incomeCode,
        public string $incomeName,
        public string $costCenter,
        public string $source,
        public float $value,
        public float $total,
        public float $vat,
    ) {
    }

    /**
     * @return array{income_code: string, income_name: string, cost_center: string, source: string, value: float, total: float, vat: float}
     */
    public function toArray(): array
    {
        return [
            'income_code' => $this->incomeCode,
            'income_name' => $this->incomeName,
            'cost_center' => $this->costCenter,
            'source' => $this->source,
            'value' => $this->value,
            'total' => $this->total,
            'vat' => $this->vat,
        ];
    }
}

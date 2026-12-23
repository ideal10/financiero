<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * Un ingreso por venta de bienes y servicios (`tesoingresos_ventas`) como lo
 * necesita la liquidación: su concepto contable, su IVA y si está completo.
 */
final readonly class IngresoLiquidable
{
    public function __construct(
        public string $code,
        public string $name,
        public string $type,
        public bool $isTaxed,
        public string $vatCode,
        public string $accountingConcept,
        public bool $isParametrized,
    ) {
    }

    /**
     * @return array{code: string, name: string, type: string, taxed: bool, parametrized: bool}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'type' => $this->type, 'taxed' => $this->isTaxed, 'parametrized' => $this->isParametrized];
    }
}

<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * Lo que una lectura suma a una columna de un rubro, en el periodo pedido o
 * en el anterior (ver ValoresDependencia).
 */
final readonly class MovimientoDependencia
{
    public function __construct(
        public RubroDependencia $rubro,
        public string $columna,
        public float $valor,
        public string $periodo = ValoresDependencia::PERIODO,
    ) {
    }
}

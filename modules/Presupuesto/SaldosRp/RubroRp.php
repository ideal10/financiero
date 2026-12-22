<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SaldosRp;

/**
 * El rubro de una fila del reporte por rubro, con sus clasificadores.
 */
final readonly class RubroRp
{
    public function __construct(
        public string $rubro,
        public string $cuenta,
        public string $nombreCuenta,
        public string $fuente,
        public string $nombreFuente,
        public string $cpc,
        public string $medioPago,
        public string $vigenciaGasto,
        public string $bpin,
        public string $programatico,
        public string $seccion,
    ) {
    }
}

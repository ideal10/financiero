<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Lo leído de una tabla para un rubro (base, cuenta, dependencia, vigencia
 * del gasto, fuente y medio de pago) y un CPC (vacío si la línea no tiene):
 * una columna (ver ValoresEjecucion::COLUMNAS) y su valor.
 */
final readonly class MovimientoGastoCpc
{
    public function __construct(
        public string $columna,
        public float $valor,
        public string $cuenta,
        public string $seccion,
        public string $vigenciaGasto,
        public string $fuente,
        public string $medioPago,
        public string $cpc = '',
        public string $unidad = '',
    ) {
    }

    public function valores(): ValoresEjecucion
    {
        return (new ValoresEjecucion())->con($this->columna, $this->valor);
    }

    /** El movimiento de la ejecución general, con que comparan los clasificadores de gastos. */
    public function sinCpc(): Movimiento
    {
        return Movimiento::funcionamiento($this->columna, $this->valor, $this->cuenta, $this->fuente, $this->seccion, $this->vigenciaGasto, $this->medioPago, $this->unidad);
    }

    /**
     * La llave del rubro: la de la legacy (`validaArray`: cuenta, dependencia,
     * vigencia del gasto, medio y fuente) más la base de la red.
     */
    public function claveRubro(): string
    {
        return implode("\x1f", [$this->unidad, $this->cuenta, $this->vigenciaGasto, $this->seccion, $this->fuente, $this->medioPago]);
    }
}

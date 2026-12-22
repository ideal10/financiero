<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Un valor de la ejecución de gastos, ya sumado por rubro: de una columna
 * (ValoresEjecucion::COLUMNAS) de un rubro de funcionamiento (cuenta, fuente,
 * dependencia, vigencia del gasto y medio de pago) o de inversión
 * (programático y BPIN en vez de la cuenta), de una base de la red. La
 * ejecución de inversión puede traer además la cuenta y el CPC de sus líneas
 * (ver EjecucionGastosQuery::leer() con `porCuenta`).
 */
final readonly class Movimiento
{
    public const string FUNCIONAMIENTO = 'funcionamiento';

    public const string INVERSION = 'inversion';

    public function __construct(
        public string $clase,
        public string $columna,
        public float $valor,
        public string $cuenta,
        public string $programatico,
        public string $bpim,
        public string $fuente,
        public string $seccion,
        public string $vigenciaGasto,
        public string $medioPago,
        public string $unidad = '',
        public string $cpc = '',
    ) {
    }

    public static function funcionamiento(string $columna, float $valor, string $cuenta, string $fuente, string $seccion, string $vigenciaGasto, string $medioPago, string $unidad = ''): self
    {
        return new self(self::FUNCIONAMIENTO, $columna, $valor, $cuenta, '', '', $fuente, $seccion, $vigenciaGasto, $medioPago, $unidad);
    }

    public static function inversion(string $columna, float $valor, string $programatico, string $bpim, string $fuente, string $seccion, string $vigenciaGasto, string $medioPago, string $unidad = '', string $cuenta = '', string $cpc = ''): self
    {
        return new self(self::INVERSION, $columna, $valor, $cuenta, $programatico, $bpim, $fuente, $seccion, $vigenciaGasto, $medioPago, $unidad, $cpc);
    }

    /**
     * La llave del rubro: todo menos la columna y el valor.
     */
    public function llave(): string
    {
        return implode('|', [$this->clase, $this->unidad, $this->cuenta, $this->programatico, $this->bpim, $this->fuente, $this->seccion, $this->vigenciaGasto, $this->medioPago, $this->cpc]);
    }
}

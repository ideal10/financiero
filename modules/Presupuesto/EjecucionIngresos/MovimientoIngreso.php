<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

/**
 * Un valor leído de una tabla (inicial, adición, reducción o recaudo) ya
 * sumado por cuenta, dependencia, vigencia del gasto, fuente, medio de pago,
 * CPC y clasificador, de una base de la red (`unidad`). En un recaudo,
 * `origen` es la lectura de la que viene (EjecucionIngresosQuery::RECAUDOS).
 */
final readonly class MovimientoIngreso
{
    public const array COLUMNAS = ['inicial', 'adicion', 'reduccion', 'recaudo'];

    public function __construct(
        public string $columna,
        public float $valor,
        public string $cuenta,
        public string $seccion,
        public string $vigenciaGasto,
        public string $fuente,
        public string $medioPago,
        public string $cpc = '',
        public string $clasificador = '',
        public string $unidad = '',
        public string $origen = '',
    ) {
    }

    public function valores(): ValoresIngresos
    {
        return ValoresIngresos::de($this->columna, $this->valor);
    }

    /**
     * La fila del rubro a la que suma: todo menos el CPC, que solo abre el
     * desglose debajo de ella.
     */
    public function claveRubro(): string
    {
        return implode("\x1f", [$this->unidad, $this->cuenta, $this->vigenciaGasto, $this->seccion, $this->fuente, $this->medioPago, $this->clasificador]);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;

/**
 * Los valores de una fila en el rango de fechas y en el periodo anterior (del
 * 1 de enero al día antes de la fecha inicial), como
 * EjecucionCuentasOrdenar::setTotalyPorcentajes() de la legacy. El inicial va
 * siempre en el rango.
 */
final readonly class ValoresPeriodo
{
    public function __construct(
        public ValoresIngresos $periodo = new ValoresIngresos(),
        public ValoresIngresos $anterior = new ValoresIngresos(),
    ) {
    }

    public function con(MovimientoIngreso $movimiento, bool $anterior = false): self
    {
        return $anterior
            ? new self($this->periodo, $this->anterior->mas($movimiento->valores()))
            : new self($this->periodo->mas($movimiento->valores()), $this->anterior);
    }

    public function mas(self $otros): self
    {
        return new self($this->periodo->mas($otros->periodo), $this->anterior->mas($otros->anterior));
    }

    /**
     * El rango y el periodo anterior juntos.
     */
    public function acumulado(): ValoresIngresos
    {
        return $this->periodo->mas($this->anterior);
    }

    /**
     * Un rubro sale si la suma de sus columnas, con el periodo anterior, es
     * mayor que cero. A diferencia de la ejecución general, uno con solo una
     * reducción sí sale, y uno que solo se movió antes del rango también.
     */
    public function seMuestra(): bool
    {
        $total = $this->acumulado();

        return round($total->inicial + $total->adicion + $total->reduccion + $total->recaudo, 2) > 0;
    }

    /**
     * La fila va en amarillo si su definitivo, con lo anterior, es negativo
     * (en pesos enteros, como validarPresupuesto() de la legacy).
     */
    public function alerta(): bool
    {
        return round($this->acumulado()->definitivo()) < 0;
    }

    /**
     * El recaudo sobre el definitivo en puntos enteros, como la legacy; sin
     * definitivo es 0.
     */
    public static function porcentaje(ValoresIngresos $valores): float
    {
        return $valores->definitivo() > 0 ? round(round($valores->recaudo / $valores->definitivo(), 2) * 100, 2) : 0.0;
    }

    /**
     * Las columnas del rango, para la pantalla, el PDF y el Excel general.
     *
     * @return array{inicial: float, adicion: float, reduccion: float, definitivo: float, recaudo: float, saldo: float, porcentaje: float}
     */
    public function pantalla(): array
    {
        return ['porcentaje' => self::porcentaje($this->periodo)] + $this->periodo->completos();
    }
}

<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

/**
 * Los valores de una fila de la ejecución de ingresos: presupuesto inicial,
 * adiciones, reducciones y recaudos; el definitivo, el saldo por recaudar y
 * el porcentaje en ejecución se calculan.
 */
final readonly class ValoresIngresos
{
    public function __construct(
        public float $inicial = 0.0,
        public float $adicion = 0.0,
        public float $reduccion = 0.0,
        public float $recaudo = 0.0,
    ) {
    }

    public static function de(string $columna, float $valor): self
    {
        return new self(...[$columna => $valor]);
    }

    public function mas(self $otros): self
    {
        return new self(
            $this->inicial + $otros->inicial,
            $this->adicion + $otros->adicion,
            $this->reduccion + $otros->reduccion,
            $this->recaudo + $otros->recaudo,
        );
    }

    public function definitivo(): float
    {
        return $this->inicial + $this->adicion - $this->reduccion;
    }

    public function saldo(): float
    {
        return $this->definitivo() - $this->recaudo;
    }

    /**
     * El recaudo sobre el definitivo, en porcentaje con dos decimales. Sin
     * definitivo es 0: la legacy mostraba el recaudo por cien (un recaudo de
     * 1.596.100 sin presupuesto salía como 159.610.000 %).
     */
    public function porcentaje(): float
    {
        $definitivo = $this->definitivo();

        return round($definitivo == 0.0 ? 0.0 : $this->recaudo / $definitivo * 100, 2);
    }

    /**
     * Si la fila de un rubro se muestra, como la legacy: con definitivo,
     * recaudo, inicial o adición mayor que cero. Un rubro con solo una
     * reducción no sale (ni suma en sus mayores).
     */
    public function seMuestra(): bool
    {
        return $this->definitivo() > 0 || $this->recaudo > 0 || $this->inicial > 0 || $this->adicion > 0;
    }

    /**
     * @return array{inicial: float, adicion: float, reduccion: float, definitivo: float, recaudo: float, saldo: float, porcentaje: float}
     */
    public function completos(): array
    {
        return [
            'inicial' => round($this->inicial, 2),
            'adicion' => round($this->adicion, 2),
            'reduccion' => round($this->reduccion, 2),
            'definitivo' => round($this->definitivo(), 2),
            'recaudo' => round($this->recaudo, 2),
            'saldo' => round($this->saldo(), 2),
            'porcentaje' => $this->porcentaje(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReporteFuentes;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;

/**
 * Una fuente en una vigencia del gasto: su presupuesto de ingresos y de
 * gastos, lo recaudado y lo pagado.
 */
final readonly class FilaFuente
{
    public function __construct(
        public string $fuente,
        public string $nombre,
        public string $vigenciaGasto,
        public string $nombreVigencia,
        public ValoresIngresos $ingresos,
        public ValoresEjecucion $gastos,
    ) {
    }

    /**
     * Los valores de la fila, en el orden de las columnas.
     *
     * @return array{inicial_ingresos: float, inicial_gastos: float, adicion_ingresos: float, adicion_gastos: float, reduccion_ingresos: float, reduccion_gastos: float, credito: float, contracredito: float, definitivo_ingresos: float, definitivo_gastos: float, recaudo: float, pago: float, diferencia: float}
     */
    public function valores(): array
    {
        $ingresos = $this->ingresos->completos();

        return [
            'inicial_ingresos' => $ingresos['inicial'],
            'inicial_gastos' => $this->gastos->inicial,
            'adicion_ingresos' => $ingresos['adicion'],
            'adicion_gastos' => $this->gastos->adicion,
            'reduccion_ingresos' => $ingresos['reduccion'],
            'reduccion_gastos' => $this->gastos->reduccion,
            'credito' => $this->gastos->credito,
            'contracredito' => $this->gastos->contracredito,
            'definitivo_ingresos' => $ingresos['definitivo'],
            'definitivo_gastos' => $this->gastos->definitivo(),
            'recaudo' => $ingresos['recaudo'],
            'pago' => $this->gastos->egreso,
            'diferencia' => round($ingresos['recaudo'] - $this->gastos->egreso, 2) + 0.0,
        ];
    }

    public function vacia(): bool
    {
        return array_filter($this->valores(), fn (float $valor): bool => $valor != 0.0) === [];
    }

    public function vigencia(): string
    {
        return $this->vigenciaGasto === '' ? 'Sin vigencia registrada' : trim($this->vigenciaGasto.' - '.$this->nombreVigencia, ' -');
    }
}

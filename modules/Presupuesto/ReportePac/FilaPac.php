<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

/**
 * Una fuente del reporte PAC con lo recaudado y lo pagado por mes
 * (`aaaa-mm`). Un mes sin movimiento no está en el arreglo.
 */
final readonly class FilaPac
{
    /**
     * @param  array<string, float>  $recaudos
     * @param  array<string, float>  $pagos
     */
    public function __construct(
        public string $fuente,
        public string $nombre,
        public array $recaudos,
        public array $pagos,
    ) {
    }

    /**
     * El valor de una sección (ReportePac::SECCIONES) en un mes.
     */
    public function valor(string $seccion, string $mes): float
    {
        $recaudo = $this->recaudos[$mes] ?? 0.0;
        $pago = $this->pagos[$mes] ?? 0.0;

        return match ($seccion) {
            'recaudos' => $recaudo,
            'pagos' => $pago,
            'diferencias' => round($recaudo - $pago, 2) + 0.0,
        };
    }
}

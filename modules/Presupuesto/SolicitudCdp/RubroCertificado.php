<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * Un rubro de un certificado de proyecto: lo certificado y lo que ya se pidió
 * de él en solicitudes de CDP sin anular. La cuenta y los clasificadores no
 * vienen en el certificado: se escogen en la solicitud.
 */
final readonly class RubroCertificado
{
    /**
     * @param  LineaSolicitud  $linea  el rubro como lo tiene Presupuesto, sin cuenta; su valor es lo certificado
     */
    public function __construct(public LineaSolicitud $linea, public float $solicitado = 0.0)
    {
    }

    public function porSolicitar(): float
    {
        return max(0.0, round($this->linea->value - $this->solicitado, 2));
    }
}

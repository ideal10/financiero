<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;

/** Una solicitud, con lo que pide para el proyecto y su certificado vigente. */
final readonly class SolicitudDelProyecto
{
    /**
     * @param  array<string, float>  $rubros  RubroProyecto::llaveDe() => valor
     * @param  list<int>  $anulados  los certificados anulados que tuvo
     */
    public function __construct(
        public int $numero,
        public string $fecha,
        public string $vencimiento,
        public string $area,
        public string $objeto,
        public EstadoSolicitud $estado,
        public array $rubros,
        public int $certificado = 0,
        public string $vigenciaCertificado = '',
        public string $fechaCertificado = '',
        public array $anulados = [],
    ) {
    }

    public function valor(): float
    {
        return round(array_sum($this->rubros), 2);
    }

    public function sinCertificar(): bool
    {
        return $this->estado === EstadoSolicitud::Pendiente || $this->estado === EstadoSolicitud::Vencida;
    }
}

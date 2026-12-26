<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * Un certificado de proyecto de Planeación como lo usa la solicitud de CDP.
 */
final readonly class CertificadoParaSolicitud
{
    /**
     * @param  int  $id  `contrasolicitudproyecto.codigo`
     * @param  int  $solicitudProyecto  la solicitud de proyecto que certifica
     * @param  array<string, RubroCertificado>  $rubros  por LineaSolicitud::budgetKey()
     * @param  list<int>  $parecidas  números de solicitudes de CDP sin certificado que piden lo mismo
     */
    public function __construct(
        public int $id,
        public int $consecutivo,
        public string $vigencia,
        public string $fecha,
        public bool $vigente,
        public string $objeto,
        public string $area,
        public string $nombreArea,
        public int $solicitudProyecto,
        public VigenciasFuturasSolicitud $futuras,
        public array $rubros,
        public array $parecidas = [],
    ) {
    }

    public function certificado(): float
    {
        return round(array_sum(array_map(static fn (RubroCertificado $rubro): float => $rubro->linea->value, $this->rubros)), 2);
    }

    public function porSolicitar(): float
    {
        return round(array_sum(array_map(static fn (RubroCertificado $rubro): float => $rubro->porSolicitar(), $this->rubros)), 2);
    }

    /**
     * @param  array<string, float>  $saldos  el de Presupuesto de cada rubro, por su llave
     * @return array<string, mixed>
     */
    public function toArray(array $saldos = []): array
    {
        return [
            'id' => $this->id,
            'number' => $this->consecutivo,
            'year' => $this->vigencia,
            'date' => $this->fecha,
            'purpose' => $this->objeto,
            'area' => $this->area,
            'area_name' => $this->nombreArea,
            'project_request' => $this->solicitudProyecto,
            'value' => $this->certificado(),
            'available' => $this->porSolicitar(),
            'similar' => $this->parecidas,
            'future_years' => $this->futuras->toArray(),
            'lines' => array_map(static fn (string $llave, RubroCertificado $rubro): array => [
                'line' => $rubro->linea->toArray(),
                'requested' => $rubro->solicitado,
                'available' => $rubro->porSolicitar(),
                'balance' => $saldos[$llave] ?? null,
            ], array_keys($this->rubros), array_values($this->rubros)),
        ];
    }
}

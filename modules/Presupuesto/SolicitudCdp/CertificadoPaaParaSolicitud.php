<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * Un certificado del plan anual de adquisiciones (Almacén) como lo usa la
 * solicitud de CDP.
 */
final readonly class CertificadoPaaParaSolicitud
{
    /**
     * @param  int  $id  `inve_certificado_paa.id`
     * @param  int  $paaId  `contraplancompras.id`; 0 si el plan ya no existe
     * @param  string  $fecha  Y-m-d
     * @param  float  $solicitado  lo que ya piden de él las solicitudes de CDP sin anular
     * @param  list<int>  $parecidas  números de solicitudes sin certificado que piden lo mismo del mismo plan
     */
    public function __construct(
        public int $id,
        public int $consecutivo,
        public string $vigencia,
        public string $fecha,
        public bool $vigente,
        public int $paaId,
        public string $paaCodigo,
        public string $objeto,
        public string $modalidad,
        public string $responsable,
        public float $valor,
        public float $solicitado = 0.0,
        public array $parecidas = [],
    ) {
    }

    public function porSolicitar(): float
    {
        return max(0.0, round($this->valor - $this->solicitado, 2));
    }

    /** Lo que le falta para cubrir ese valor; 0 si alcanza. */
    public function faltante(float $total): float
    {
        return max(0.0, round($total - $this->porSolicitar(), 2));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->consecutivo,
            'year' => $this->vigencia,
            'date' => $this->fecha,
            'plan_code' => $this->paaCodigo,
            'purpose' => $this->objeto,
            'method' => $this->modalidad,
            'in_charge' => $this->responsable,
            'value' => $this->valor,
            'available' => $this->porSolicitar(),
            'similar' => $this->parecidas,
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

/** Lo que un contrato gasta en un indicador de un proyecto, y a dónde llega en el plan de desarrollo. */
final class AporteAlPlan
{
    public float $cdp = 0.0;

    public float $compromiso = 0.0;

    public float $obligacion = 0.0;

    public float $pago = 0.0;

    /** @var list<string> "vigencia|número" de los CDP que lo pagan */
    public array $cdps = [];

    /** @var array<string, string> código => nombre */
    public array $fuentes = [];

    /**
     * @param  list<string>  $lineas  las líneas estratégicas del plan indicativo de sus metas
     * @param  list<array{codigo: string, nombre: string, unidad: string, programado: float, certificado: float, avance: float|null, cuatrienio: float|null}>  $metas  las que el proyecto tiene en el banco con ese indicador
     */
    public function __construct(
        public readonly string $vigencia,
        public readonly string $bpin,
        public readonly string $proyecto,
        public readonly string $indicador,
        public readonly string $nombreIndicador,
        public readonly string $producto,
        public readonly string $sector,
        public readonly string $programa,
        public readonly string $plan,
        public readonly array $lineas,
        public readonly array $metas,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}

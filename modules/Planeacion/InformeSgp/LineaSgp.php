<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use Modules\Planeacion\MetasPlan\EstadoEjecucion;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;

/**
 * Un recurso del SGP: lo que un proyecto tiene en una meta con una fuente, y
 * lo que se ha ejecutado de él. Sin meta, el recurso está en Presupuesto y no
 * en el banco de proyectos.
 */
final readonly class LineaSgp
{
    /**
     * @param  array<array-key, string>  $lineas  id => nombre de las líneas estratégicas de la meta
     * @param  float|null  $programado  la cantidad de la meta en la vigencia; null si no está en el plan indicativo
     * @param  float  $cantidadCertificada  la de la meta en la vigencia, de todos sus proyectos y fuentes
     * @param  bool  $repartido  si el presupuesto es de varias metas y se repartió entre ellas
     * @param  array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}  $valores
     */
    public function __construct(
        public string $bpin,
        public string $proyecto,
        public string $responsable,
        public array $lineas,
        public string $sector,
        public string $nombreSector,
        public string $programa,
        public string $nombrePrograma,
        public string $nombreProducto,
        public string $indicador,
        public string $nombreIndicador,
        public string $unidad,
        public string $meta,
        public string $nombreMeta,
        public ?float $lineaBase,
        public ?float $cuatrienio,
        public ?float $programado,
        public float $cantidadCertificada,
        public string $fuente,
        public string $nombreFuente,
        public string $medioPago,
        public bool $repartido,
        public array $valores,
    ) {
    }

    public function participacion(): ?ParticipacionSgp
    {
        return ParticipacionSgp::deFuente($this->fuente);
    }

    public function estado(): EstadoEjecucion
    {
        return EstadoEjecucion::de($this->valores['definitivo'], $this->valores['rp'], $this->valores['egreso']);
    }

    public function diferencia(): float
    {
        return round($this->valores['banco'] - $this->valores['definitivo'], 2);
    }

    /** Lo certificado de lo programado, como fracción; null si no hay nada programado. */
    public function avance(): ?float
    {
        return MetaPlan::fraccion($this->cantidadCertificada, $this->programado ?? 0.0);
    }

    /** Lo obligado del presupuesto, como fracción; null sin presupuesto. */
    public function ejecucion(): ?float
    {
        return RecursoDeMeta::ejecucion($this->valores);
    }

    /**
     * Lo presupuestado que falta por comprometer.
     *
     * @param  array<string, float>  $valores  de un recurso o de una suma
     */
    public static function saldo(array $valores): float
    {
        return round($valores['definitivo'] - $valores['rp'], 2);
    }

    public function linea(): string
    {
        return implode(', ', $this->lineas);
    }

    /**
     * @param  list<self>  $lineas
     * @return array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}
     */
    public static function sumar(array $lineas): array
    {
        return RecursoDeMeta::sumar(array_column($lineas, 'valores'));
    }
}

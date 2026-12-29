<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use Modules\Planeacion\MetasPlan\ClasificacionIndicador;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;

/** Una meta del plan en una vigencia, o en todo el cuatrienio, con los proyectos que la ejecutan. */
final readonly class MetaSeguida
{
    /**
     * @param  string  $vigencia  vacía: todo el cuatrienio
     * @param  list<ProyectoDeMeta>  $proyectos
     */
    public function __construct(
        public MetaPlan $meta,
        public ClasificacionIndicador $clasificacion,
        public string $vigencia,
        public array $proyectos,
    ) {
    }

    public function programado(): float
    {
        return $this->vigencia === '' ? $this->meta->cuatrienio : ($this->meta->programado[$this->vigencia] ?? 0.0);
    }

    public function certificado(): float
    {
        return $this->vigencia === '' ? $this->meta->certificadoTotal() : $this->meta->certificadoEn($this->vigencia);
    }

    /** Como fracción; null si no hay nada programado. */
    public function avance(): ?float
    {
        return $this->vigencia === '' ? $this->meta->avanceCuatrienio() : $this->meta->avance($this->vigencia);
    }

    public function rango(): RangoAvance
    {
        return RangoAvance::de($this->avance());
    }

    /**
     * @return array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}
     */
    public function valores(): array
    {
        return RecursoDeMeta::sumar(array_column($this->proyectos, 'valores'));
    }

    public function tieneRecursos(): bool
    {
        return $this->proyectos !== [];
    }

    public function linea(): string
    {
        return implode(', ', $this->meta->lineas);
    }

    public function sector(): string
    {
        return trim("{$this->clasificacion->sector} - {$this->clasificacion->nombreSector}", ' -');
    }

    public function programa(): string
    {
        return trim("{$this->clasificacion->programa} - {$this->clasificacion->nombrePrograma}", ' -');
    }

    /** Donde busca el texto de los filtros, sin los proyectos. */
    public function texto(): string
    {
        return "{$this->meta->codigo} {$this->meta->nombre} {$this->meta->indicador} {$this->clasificacion->nombreIndicador} {$this->clasificacion->nombreProducto}";
    }

    /** La unidad que escribió el plan; si no, la del catálogo. */
    public function unidad(): string
    {
        return $this->meta->unidad ?: $this->clasificacion->unidad;
    }

    /** Los de sus proyectos: la meta no tiene uno propio. */
    public function responsable(): string
    {
        $responsables = array_unique(array_filter(array_column($this->proyectos, 'responsable')));
        sort($responsables);

        return implode(', ', $responsables);
    }
}

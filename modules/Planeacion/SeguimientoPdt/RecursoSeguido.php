<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use Modules\Planeacion\MetasPlan\EstadoEjecucion;

/** Una fila del seguimiento por fuentes: la meta, el proyecto y la fuente. */
final readonly class RecursoSeguido
{
    public function __construct(
        public MetaSeguida $meta,
        public ProyectoDeMeta $proyecto,
        public FuenteDeMeta $fuente,
    ) {
    }

    public function estado(): EstadoEjecucion
    {
        return EstadoEjecucion::de($this->fuente->valores['definitivo'], $this->fuente->valores['rp'], $this->fuente->valores['egreso']);
    }

    /** La misma meta en otro indicador es otra. */
    public function llaveMeta(): string
    {
        return "{$this->meta->meta->indicador}|{$this->meta->meta->codigo}";
    }
}

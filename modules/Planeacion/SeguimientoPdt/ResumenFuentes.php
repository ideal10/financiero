<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use Modules\Planeacion\MetasPlan\RecursoDeMeta;

/** Varios recursos juntos: los de una fuente, los de un tipo o todos. */
final readonly class ResumenFuentes
{
    /**
     * @param  non-empty-list<RecursoSeguido>|array{}  $recursos
     */
    public function __construct(public string $codigo, public string $nombre, public array $recursos)
    {
    }

    public function metas(): int
    {
        return count(array_unique(array_map(static fn (RecursoSeguido $recurso): string => $recurso->llaveMeta(), $this->recursos)));
    }

    public function proyectos(): int
    {
        return count(array_unique(array_map(static fn (RecursoSeguido $recurso): string => 'p'.$recurso->proyecto->bpin, $this->recursos)));
    }

    /**
     * @return array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}
     */
    public function valores(): array
    {
        return RecursoDeMeta::sumar(array_map(static fn (RecursoSeguido $recurso): array => $recurso->fuente->valores, $this->recursos));
    }

    /** Lo del presupuesto que todavía no tiene RP. */
    public function sinComprometer(): float
    {
        $valores = $this->valores();

        return round($valores['definitivo'] - $valores['rp'], 2);
    }
}

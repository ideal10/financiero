<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use Modules\Planeacion\MetasPlan\RecursoDeMeta;

/** Cómo van varias metas juntas: cuántas hay en cada rango, su avance y su ejecución. */
final readonly class ResumenMetas
{
    /**
     * @param  list<MetaSeguida>  $metas
     */
    public function __construct(public string $nombre, private array $metas)
    {
    }

    public function cantidad(): int
    {
        return count($this->metas);
    }

    /** Las que tienen proyectos con recursos: las del avance financiero. */
    public function conRecursos(): int
    {
        return count(array_filter($this->metas, static fn (MetaSeguida $meta): bool => $meta->tieneRecursos()));
    }

    /**
     * @return array<string, int>  valor de RangoAvance => cuántas
     */
    public function rangos(): array
    {
        $rangos = array_fill_keys(array_keys(RangoAvance::nombres()), 0);
        foreach ($this->metas as $meta) {
            $rangos[$meta->rango()->value]++;
        }

        return $rangos;
    }

    /** Las que llegaron a lo programado. */
    public function cumplidas(): int
    {
        return count(array_filter($this->metas, static fn (MetaSeguida $meta): bool => ($meta->avance() ?? 0.0) >= 1.0));
    }

    /**
     * El promedio de las metas programadas, como fracción. Una por encima del
     * 100 % cuenta como 100 %, para que no tape a las que van atrasadas.
     */
    public function avance(): ?float
    {
        $avances = array_filter(array_map(static fn (MetaSeguida $meta): ?float => $meta->avance(), $this->metas), static fn (?float $avance): bool => $avance !== null);

        return $avances === [] ? null : round(array_sum(array_map(static fn (float $avance): float => min($avance, 1.0), $avances)) / count($avances), 4);
    }

    /**
     * @return array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}
     */
    public function valores(): array
    {
        return RecursoDeMeta::sumar(array_map(static fn (MetaSeguida $meta): array => $meta->valores(), $this->metas));
    }
}

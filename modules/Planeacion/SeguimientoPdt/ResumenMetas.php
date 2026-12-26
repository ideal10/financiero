<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use Modules\Planeacion\MetasPlan\RecursoDeMeta;

/** Cómo van varias metas juntas: cuántas hay en cada estado, su avance y su ejecución. */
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

    /**
     * @return array<string, int>  valor de EstadoMeta => cuántas
     */
    public function estados(): array
    {
        $estados = array_fill_keys(array_keys(EstadoMeta::nombres()), 0);
        foreach ($this->metas as $meta) {
            $estados[$meta->estado()->value]++;
        }

        return $estados;
    }

    /** Las que llegaron a lo programado. */
    public function cumplidas(): int
    {
        return $this->estados()[EstadoMeta::Cumplida->value] + $this->estados()[EstadoMeta::Superada->value];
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

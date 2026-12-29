<?php

declare(strict_types=1);

namespace Modules\Planeacion\TableroProyectos;

use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\RadiografiaProyecto\EstadoCuadre;
use Modules\Planeacion\SeguimientoPdt\MetaSeguida;
use Modules\Planeacion\SeguimientoPdt\ProyectoDeMeta;
use Modules\Planeacion\SeguimientoPdt\ResumenMetas;

/** Un proyecto del tablero: sus metas y lo que tiene en ellas. */
final readonly class ProyectoTablero
{
    /**
     * @param  non-empty-list<array{meta: MetaSeguida, parte: ProyectoDeMeta}>  $partes  una por meta
     * @param  EstadoCuadre|null  $cuadre  el de su radiografía; null si no tiene en la vigencia
     */
    public function __construct(
        public string $bpin,
        private array $partes,
        public ?EstadoCuadre $cuadre = null,
    ) {
    }

    /** Sus metas. Una meta de varios proyectos cuenta en cada uno con el avance de toda la meta. */
    public function metas(): ResumenMetas
    {
        return new ResumenMetas($this->nombre(), array_column($this->partes, 'meta'));
    }

    /** Cuántas de sus metas también son de otro proyecto. */
    public function compartidas(): int
    {
        return count(array_filter($this->partes, static fn (array $parte): bool => count($parte['meta']->proyectos) > 1));
    }

    public function nombre(): string
    {
        return $this->ultima()->nombre;
    }

    public function responsable(): string
    {
        return $this->ultima()->responsable;
    }

    /** La última en la que tiene recursos: la que se abre en la radiografía. */
    public function vigencia(): string
    {
        return $this->ultima()->vigencia;
    }

    /**
     * Solo lo suyo, aunque comparta la meta.
     *
     * @return array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}
     */
    public function valores(): array
    {
        return RecursoDeMeta::sumar(array_map(static fn (array $parte): array => $parte['parte']->valores, $this->partes));
    }

    /**
     * Lo certificado menos lo obligado, en puntos porcentuales: negativa si la
     * plata va adelante de las metas. Null sin programación o sin presupuesto.
     */
    public function brecha(): ?float
    {
        [$fisico, $financiero] = [$this->metas()->avance(), RecursoDeMeta::ejecucion($this->valores())];

        return $fisico === null || $financiero === null ? null : round(($fisico - $financiero) * 100, 2);
    }

    private function ultima(): ProyectoDeMeta
    {
        return array_reduce(array_column($this->partes, 'parte'), static fn (?ProyectoDeMeta $una, ProyectoDeMeta $otra): ProyectoDeMeta => $una === null || $otra->vigencia > $una->vigencia ? $otra : $una);
    }
}

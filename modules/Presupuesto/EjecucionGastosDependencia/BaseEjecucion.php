<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * La ejecución de una base de la red (la "sección" de la legacy): sus
 * dependencias y la suma de ellas.
 */
final readonly class BaseEjecucion
{
    /**
     * @param  list<DependenciaEjecucion>  $dependencias
     */
    public function __construct(public string $codigo, public string $nombre, public array $dependencias)
    {
    }

    /**
     * @return array{gastos: ValoresDependencia, funcionamiento: ValoresDependencia, inversion: ValoresDependencia}
     */
    public function totales(): array
    {
        return EjecucionDependencia::sumar(array_map(fn (DependenciaEjecucion $dependencia): array => $dependencia->totales(), $this->dependencias));
    }

    /**
     * @return array{codigo: string, nombre: string, totales: array<string, array<string, float>>, dependencias: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'totales' => EjecucionDependencia::pantallaDe($this->totales()),
            'dependencias' => array_map(fn (DependenciaEjecucion $dependencia): array => $dependencia->toArray(), $this->dependencias),
        ];
    }
}

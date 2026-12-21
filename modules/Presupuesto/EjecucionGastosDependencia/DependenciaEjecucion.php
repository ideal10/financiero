<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * La ejecución de una dependencia (sección presupuestal) de una base: sus
 * filas y sus totales de gastos, funcionamiento e inversión.
 */
final readonly class DependenciaEjecucion
{
    /**
     * @param  list<FilaDependencia>  $filas
     */
    public function __construct(public string $codigo, public string $nombre, public array $filas)
    {
    }

    /**
     * La suma de los rubros: el total de gastos y los de funcionamiento e
     * inversión.
     *
     * @return array{gastos: ValoresDependencia, funcionamiento: ValoresDependencia, inversion: ValoresDependencia}
     */
    public function totales(): array
    {
        $totales = ['gastos' => ValoresDependencia::vacios(), RubroDependencia::FUNCIONAMIENTO => ValoresDependencia::vacios(), RubroDependencia::INVERSION => ValoresDependencia::vacios()];
        foreach ($this->filas as $fila) {
            if ($fila->esRubro()) {
                $totales['gastos'] = $totales['gastos']->mas($fila->valores);
                $totales[$fila->clase] = $totales[$fila->clase]->mas($fila->valores);
            }
        }

        return $totales;
    }

    /**
     * Los sectores de inversión de la dependencia, por código.
     *
     * @return array<string, array{nombre: string, valores: ValoresDependencia}>
     */
    public function sectores(): array
    {
        $sectores = [];
        foreach ($this->filas as $fila) {
            if ($fila->nivel === FilaDependencia::SECTOR) {
                $sectores[$fila->codigo] = ['nombre' => $fila->nombre, 'valores' => $fila->valores];
            }
        }

        return $sectores;
    }

    /**
     * @return array{codigo: string, nombre: string, totales: array<string, array<string, float>>, filas: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'totales' => EjecucionDependencia::pantallaDe($this->totales()),
            'filas' => array_map(fn (FilaDependencia $fila): array => $fila->toArray(), $this->filas),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

/**
 * La ejecución de una dependencia de una base: sus filas y su total.
 */
final readonly class DependenciaIngresos
{
    /**
     * @param  list<FilaDependencia>  $filas
     */
    public function __construct(public string $codigo, public string $nombre, public array $filas)
    {
    }

    public function total(): ValoresPeriodo
    {
        return array_reduce(
            $this->filas,
            static fn (ValoresPeriodo $total, FilaDependencia $fila): ValoresPeriodo => $fila->esRubro() ? $total->mas($fila->valores) : $total,
            new ValoresPeriodo(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'total' => $this->total()->pantalla(),
            'filas' => array_map(static fn (FilaDependencia $fila): array => $fila->toArray(), $this->filas),
        ];
    }
}

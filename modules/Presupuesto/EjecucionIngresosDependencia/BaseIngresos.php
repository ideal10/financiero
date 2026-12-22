<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresosDependencia;

/**
 * La ejecución de una sección presupuestal (una base de la red): sus
 * dependencias activas y la suma de ellas.
 */
final readonly class BaseIngresos
{
    /**
     * @param  list<DependenciaIngresos>  $dependencias
     */
    public function __construct(public string $codigo, public string $nombre, public array $dependencias)
    {
    }

    public function total(): ValoresPeriodo
    {
        return array_reduce(
            $this->dependencias,
            static fn (ValoresPeriodo $total, DependenciaIngresos $dependencia): ValoresPeriodo => $total->mas($dependencia->total()),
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
            'dependencias' => array_map(static fn (DependenciaIngresos $dependencia): array => $dependencia->toArray(), $this->dependencias),
        ];
    }
}

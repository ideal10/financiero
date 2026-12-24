<?php

declare(strict_types=1);

namespace Modules\Planeacion\Poai;

/**
 * Un recurso del POAI: lo que un proyecto invierte en una meta con una fuente
 * durante la vigencia.
 */
final readonly class RenglonPoai
{
    /**
     * @param  array<array-key, string>  $lineas  id => nombre de las líneas estratégicas del programa
     * @param  list<string>  $actividades  las del proyecto para el indicador
     * @param  float|null  $programado  la cantidad de la meta en la vigencia; null si la meta no está en el plan indicativo
     */
    public function __construct(
        public int $proyecto,
        public string $bpin,
        public string $objeto,
        public int $dependencia,
        public string $nombreDependencia,
        public array $lineas,
        public string $sector,
        public string $nombreSector,
        public string $programa,
        public string $nombrePrograma,
        public string $subprograma,
        public string $nombreSubprograma,
        public string $producto,
        public string $nombreProducto,
        public string $indicador,
        public string $nombreIndicador,
        public string $unidad,
        public string $meta,
        public string $nombreMeta,
        public float $lineaBase,
        public float $cuatrienio,
        public ?float $programado,
        public array $actividades,
        public string $fuente,
        public string $nombreFuente,
        public string $medioPago,
        public float $valor,
    ) {
    }

    public function linea(): string
    {
        return implode(', ', $this->lineas);
    }
}

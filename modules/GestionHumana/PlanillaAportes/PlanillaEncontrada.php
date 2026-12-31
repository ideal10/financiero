<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use Modules\GestionHumana\Pago\EstadoPago;

/** Una fila de Planilla > Buscar. */
final readonly class PlanillaEncontrada
{
    /**
     * @param  string  $mes  AAAA-MM
     * @param  list<int>  $pagos  los que une
     * @param  float  $entidad  lo que aporta la entidad
     * @param  float  $total  con lo de los empleados
     * @param  string  $buscable  la descripción, los nombres y los documentos
     */
    public function __construct(
        public int $id,
        public string $fecha,
        public string $mes,
        public string $descripcion,
        public array $pagos,
        public int $personas,
        public float $entidad,
        public float $total,
        public ?int $solicitud,
        public EstadoPago $estado,
        public string $buscable,
    ) {
    }

    /** @return array<string, int|float|string|list<int>|null>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['estado' => $this->estado->value] + array_diff_key(get_object_vars($this), ['buscable' => true]);
    }
}

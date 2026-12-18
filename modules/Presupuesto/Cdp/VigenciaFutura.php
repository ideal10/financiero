<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A future year a CDP commits (`ccpetcdp_vigencias_futuras_det`): the year,
 * and the sector, source and project as typed, and the value.
 */
final readonly class VigenciaFutura
{
    public function __construct(
        public string $year,
        public string $sector,
        public string $source,
        public string $project,
        public float $value,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a `ccpetcdp_vigencias_futuras_det` row
     */
    public static function fromRow(array $row): self
    {
        return new self((string) $row['vigencia'], (string) $row['sector'], (string) $row['fuente'], (string) $row['proyecto'], (float) $row['valor']);
    }

    /**
     * @return array{year: string, sector: string, source: string, project: string, value: float}
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}

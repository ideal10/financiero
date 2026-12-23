<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * Una retención de un recaudo de bienes y servicios: de la liquidación (tipo
 * L, no se puede quitar) o agregada al recaudar (tipo N).
 *
 * El código es el de la retención (`tesoretenciones.codigo`); la página vieja
 * usaba su `id` con un cero adelante, y donde no coincidían contabilizaba otra.
 */
final readonly class RetencionIngreso
{
    public const string FROM_SETTLEMENT = 'L';

    public const string ADDED = 'N';

    public function __construct(
        public string $code,
        public string $name,
        public string $percentage,
        public float $value,
        public string $type,
    ) {
    }

    public function isFromSettlement(): bool
    {
        return $this->type === self::FROM_SETTLEMENT;
    }

    /**
     * @return array{code: string, name: string, percentage: string, value: float, type: string}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'percentage' => $this->percentage, 'value' => $this->value, 'type' => $this->type];
    }
}

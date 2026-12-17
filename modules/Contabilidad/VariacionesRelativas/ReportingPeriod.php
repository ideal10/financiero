<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use App\Query;
use mysqli;

/**
 * A CHIP reporting period (`chip_periodos`): its code is "1" and the first
 * and last months, two digits each ("10103" is January to March).
 */
final readonly class ReportingPeriod
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
    ) {
    }

    /**
     * The active periods, by id, as the legacy screen listed them.
     *
     * @return list<self>
     */
    public static function active(mysqli $connection): array
    {
        return array_map(
            fn (array $row): self => new self((int) $row['id'], (string) $row['periodo'], (string) $row['nombre']),
            Query::select($connection, "SELECT id, periodo, nombre FROM chip_periodos WHERE estado = 'S' ORDER BY id"),
        );
    }

    /**
     * The active period with this id, or null.
     */
    public static function activeById(mysqli $connection, int $id): ?self
    {
        foreach (self::active($connection) as $period) {
            if ($period->id === $id) {
                return $period;
            }
        }

        return null;
    }

    public function firstMonth(): int
    {
        return (int) substr($this->code, 1, 2);
    }

    public function lastMonth(): int
    {
        return (int) substr($this->code, 3, 2);
    }

    public function hasValidMonths(): bool
    {
        return preg_match('/^\d{5}$/', $this->code) === 1
            && $this->firstMonth() >= 1 && $this->lastMonth() <= 12 && $this->firstMonth() <= $this->lastMonth();
    }

    /**
     * @return array{id: int, code: string, name: string}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'code' => $this->code, 'name' => $this->name];
    }
}

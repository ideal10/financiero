<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use Illuminate\Database\Connection;

/**
 * A CHIP reporting period (`chip_periodos`): its code is "1" and the first
 * and last months, two digits each ("10103" is January to March).
 */
final readonly class PeriodoChip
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
    public static function active(Connection $db): array
    {
        return $db->table('chip_periodos')
            ->select('id', 'periodo', 'nombre')
            ->where('estado', 'S')
            ->orderBy('id')
            ->get()
            ->map(fn (object $row): self => new self((int) $row->id, (string) $row->periodo, (string) $row->nombre))
            ->all();
    }

    /**
     * The active period with this id, or null.
     */
    public static function activeById(Connection $db, int $id): ?self
    {
        foreach (self::active($db) as $period) {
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

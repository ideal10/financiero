<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\Anexo6;

use App\Query;
use mysqli;

/** The half-year periods the annex is asked for (chip_periodos with estado 'A'). */
final readonly class PeriodosAnexo6
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return list<array{id: int, code: string, name: string}> `code` is "1" + first month + last month
     */
    public function all(): array
    {
        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'code' => (string) $row['periodo'], 'name' => (string) $row['nombre']],
            Query::select($this->connection, "SELECT id, periodo, nombre FROM chip_periodos WHERE estado = 'A' ORDER BY id"),
        );
    }
}

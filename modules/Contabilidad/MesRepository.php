<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;

/**
 * Reads the months (`meses`) the legacy screens offered in their month
 * selects.
 */
final class MesRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The active months (`estado = 'S'`), in the order the table returns
     * them.
     *
     * @return list<array{number: int, name: string}>
     */
    public function active(): array
    {
        return $this->db->table('meses')
            ->select('id', 'nombre')
            ->where('estado', 'S')
            ->get()
            ->map(fn (object $row): array => ['number' => (int) $row->id, 'name' => trim((string) $row->nombre)])
            ->all();
    }
}

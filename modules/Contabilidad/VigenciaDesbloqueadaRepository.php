<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * Reads the years not locked in `admbloqueoanio`, which the legacy screens
 * offered in their year selects.
 */
final class VigenciaDesbloqueadaRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The years with `bloqueado = 'N'`, newest first.
     *
     * @return list<string>
     */
    public function unlocked(): array
    {
        return array_map(
            fn (array $row): string => trim((string) $row['anio']),
            Query::select($this->connection, "SELECT anio FROM admbloqueoanio WHERE bloqueado = 'N' ORDER BY anio DESC"),
        );
    }
}

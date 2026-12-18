<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;

/**
 * Reads the years not locked in `admbloqueoanio`, which the legacy screens
 * offered in their year selects.
 */
final class VigenciaDesbloqueadaRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The years with `bloqueado = 'N'`, newest first.
     *
     * @return list<string>
     */
    public function unlocked(): array
    {
        return $this->db->table('admbloqueoanio')
            ->select('anio')
            ->where('bloqueado', 'N')
            ->orderByDesc('anio')
            ->get()
            ->map(fn (object $row): string => trim((string) $row->anio))
            ->all();
    }
}

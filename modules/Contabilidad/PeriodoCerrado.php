<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * The closed-period check of `bloqueos()` in funciones.inc: a user may
 * change a document dated on or after the lock date the administrator gave
 * them (`dominios` PERMISO_MODIFICA_DOC, valor_inicial = the user's ID,
 * valor_final = the lock date). A user with no lock date may change nothing.
 */
final class PeriodoCerrado
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Whether the user may change a document dated $date (Y-m-d).
     */
    public function isOpenFor(string $user, string $date): bool
    {
        $rows = Query::select(
            $this->connection,
            "SELECT COUNT(*) AS locks FROM dominios
              WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' AND valor_final <= ? AND valor_inicial = ?",
            [$date, $user],
        );

        return (int) ($rows[0]['locks'] ?? 0) >= 1;
    }

    /**
     * Whether some active user may change a document dated $date (Y-m-d), for
     * a write nobody in particular makes. A lock date the administrator never
     * set (blank on a new user) does not open the period here, nor does that of
     * a user who was disabled or deleted: either would keep it open for good.
     */
    public function isOpenForAnyone(string $date): bool
    {
        return Query::select(
            $this->connection,
            "SELECT 1 FROM dominios d
               JOIN usuarios u ON u.cc_usu = d.valor_inicial AND u.est_usu = '1'
              WHERE d.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND d.valor_final <> '' AND d.valor_final <= ?
              LIMIT 1",
            [$date],
        ) !== [];
    }
}

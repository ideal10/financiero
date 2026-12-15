<?php

declare(strict_types=1);

namespace App\Home;

use App\Query;
use mysqli;

/**
 * The tasks the home page lists under the module cards: the pending tasks
 * assigned to the user (`planacresponsables` joined to the filing they
 * answer, `planacradicacion`). Its publications are App\Home\Publications'.
 */
final class HomeFeedRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Pending tasks the user filed and must answer, assigned in the fiscal
     * year, in assignment order. The URL opens the legacy answer screen.
     *
     * @return list<array{date: string, description: string, url: string}>
     */
    public function pendingTasks(string $userDocument, int $fiscalYear): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT responsable.fechasig, filing.descripcionr, responsable.codigo, responsable.codradicacion,
                    responsable.tipot, responsable.estado
               FROM planacresponsables responsable
               JOIN planacradicacion filing ON filing.numeror = responsable.codradicacion
              WHERE responsable.estado = 'AN' AND responsable.usuariocon = ? AND YEAR(responsable.fechasig) = ?
                AND filing.usuarior = ?
              ORDER BY responsable.codigo",
            [$userDocument, $fiscalYear, $userDocument]
        );

        return array_map(static fn (array $row): array => [
            'date' => (string) $row['fechasig'],
            'description' => trim((string) $row['descripcionr']),
            'url' => 'plan-actareasresponder.php?'.http_build_query([
                'idradicado' => $row['codradicacion'],
                'idresponsable' => $row['codigo'],
                'tipoe' => $row['estado'],
                'tiporad' => $row['tipot'],
            ]),
        ], $rows);
    }
}

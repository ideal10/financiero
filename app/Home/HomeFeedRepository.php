<?php

declare(strict_types=1);

namespace App\Home;

use Illuminate\Database\Connection;

/**
 * The tasks the home page lists under the module cards: the pending tasks
 * assigned to the user (`planacresponsables` joined to the filing they
 * answer, `planacradicacion`). Its publications are App\Home\Publications'.
 */
final class HomeFeedRepository
{
    public function __construct(private readonly Connection $db)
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
        $rows = $this->db->table('planacresponsables as responsable')
            ->join('planacradicacion as filing', 'filing.numeror', '=', 'responsable.codradicacion')
            ->select(
                'responsable.fechasig',
                'filing.descripcionr',
                'responsable.codigo',
                'responsable.codradicacion',
                'responsable.tipot',
                'responsable.estado',
            )
            ->where('responsable.estado', 'AN')
            ->where('responsable.usuariocon', $userDocument)
            ->whereYear('responsable.fechasig', $fiscalYear)
            ->where('filing.usuarior', $userDocument)
            ->orderBy('responsable.codigo')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();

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

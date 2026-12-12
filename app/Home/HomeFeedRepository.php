<?php

declare(strict_types=1);

namespace App\Home;

use App\Query;
use mysqli;

/**
 * The tasks and publications the home page lists under the module cards:
 * the pending tasks assigned to the user (`planacresponsables` joined to the
 * filing they answer, `planacradicacion`) and the publications of interest
 * (`infor_interes`).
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

    /**
     * Publications of interest, newest first. The title is in sentence case,
     * as the home page always showed it.
     *
     * @return list<array{id: int, date: string, title: string, imageFile: ?string}>
     */
    public function publications(): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT indices, fecha_inicio, titulos, imgnombre FROM infor_interes ORDER BY DATE(fecha_inicio) DESC, indices DESC'
        );

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['indices'],
            'date' => (string) $row['fecha_inicio'],
            'title' => self::sentenceCase(trim((string) $row['titulos'])),
            'imageFile' => ($row['imgnombre'] ?? '') !== '' ? basename((string) $row['imgnombre']) : null,
        ], $rows);
    }

    private static function sentenceCase(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');

        return mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($lower, 1, null, 'UTF-8');
    }
}

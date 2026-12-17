<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;
use RuntimeException;

/**
 * The Reporte de recaudos por clasificar (teso-reporteidentificados.php):
 * every unclassified collection (`tesosinidentificar`, movement 201) in the
 * dates and status asked, newest number first, each with its identification.
 * Unlike the Buscar screen, nothing has to be filtered: without filters it
 * lists them all.
 */
final readonly class IdentificationReport
{
    private LegacyNames $names;

    public function __construct(private mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
    }

    /**
     * @return list<IdentificationReportRow>
     */
    public function rows(IdentificationReportFilters $filters): array
    {
        $conditions = ["tipo_mov = '201'"];
        $parameters = [];
        if ($filters->dateFrom !== '' && $filters->dateTo !== '') {
            $conditions[] = 'fecha BETWEEN ? AND ?';
            $parameters[] = $filters->dateFrom;
            $parameters[] = $filters->dateTo;
        } elseif ($filters->dateFrom !== '') {
            $conditions[] = 'fecha >= ?';
            $parameters[] = $filters->dateFrom;
        } elseif ($filters->dateTo !== '') {
            $conditions[] = 'fecha <= ?';
            $parameters[] = $filters->dateTo;
        }
        if ($filters->status !== '') {
            $conditions[] = 'estado = ?';
            $parameters[] = $filters->status;
        }

        $collections = Query::select(
            $this->connection,
            'SELECT CAST(id_recaudo AS CHAR) AS number, concepto, tercero, ncuentaban, fecha, CAST(valortotal AS CHAR) AS valortotal, estado
               FROM tesosinidentificar WHERE '.implode(' AND ', $conditions).' ORDER BY id_recaudo DESC',
            $parameters,
        );

        $statement = $this->connection->prepare('SELECT id FROM tesoidentificar WHERE idcomp = ?');
        if ($statement === false) {
            throw new RuntimeException('Could not prepare the query: '.$this->connection->error);
        }

        try {
            return array_map(fn (array $collection): IdentificationReportRow => new IdentificationReportRow(
                (string) $collection['number'],
                (string) $collection['concepto'],
                (string) $collection['tercero'],
                $this->names->thirdParty((string) $collection['tercero']),
                (string) $collection['ncuentaban'],
                (string) $collection['fecha'],
                (float) $collection['valortotal'],
                (string) $collection['estado'],
                $collection['estado'] === IdentificationReportFilters::PENDING ? null : $this->firstIdentification($statement, (string) $collection['number']),
            ), $collections);
        } finally {
            $statement->close();
        }
    }

    /**
     * The sum of the values listed.
     *
     * @param  list<IdentificationReportRow>  $rows
     */
    public static function total(array $rows): float
    {
        return array_sum(array_map(fn (IdentificationReportRow $row): float => $row->value, $rows));
    }

    /**
     * The first row the identifications table gives for the collection, with
     * no ordering and whatever its status, as the legacy report took it.
     */
    private function firstIdentification(\mysqli_stmt $statement, string $collection): ?string
    {
        $statement->bind_param('s', $collection);
        $statement->execute();
        $statement->store_result();
        $statement->bind_result($id);
        $found = $statement->fetch() === true;
        $statement->free_result();

        return $found ? (string) $id : null;
    }
}

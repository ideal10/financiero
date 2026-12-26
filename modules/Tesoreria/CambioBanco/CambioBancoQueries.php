<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Identity\UserDirectory;
use Modules\Tesoreria\Tercero\TerceroRecord;
use App\Pagination;
use App\Query;
use mysqli;

/**
 * The SQL pieces the bank change repositories of collections share: the
 * search filters, the count, the page, the third party's name and the
 * name of the user who made a change. The class using it holds the
 * connection and the user directory.
 *
 * @property-read mysqli $connection
 * @property-read UserDirectory $users
 */
trait CambioBancoQueries
{
    /**
     * TerceroRecord::name() of the third party in $column.
     */
    private function thirdPartyName(string $column): string
    {
        return "(SELECT ".TerceroRecord::nameSql('t')."
                   FROM terceros AS t WHERE t.cedulanit = {$column} LIMIT 1)";
    }

    /**
     * The change rows with `nom_usu`, the name of the user whose document
     * is in `usuario` (null when there is none), read from the user
     * directory in one batch.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function withUserNames(array $rows): array
    {
        $users = $this->users->manyByDocuments(array_map(strval(...), array_column($rows, 'usuario')));

        return array_map(static fn (array $row): array => [...$row, 'nom_usu' => ($users[(string) $row['usuario']] ?? null)?->displayName], $rows);
    }

    /**
     * The search filters as SQL to append to a WHERE, and their values.
     *
     * @param  string  $termColumns  the SQL the free text is looked for in
     * @param  string  $thirdParty  the SQL of the document's third party
     * @return array{0: string, 1: list<string>}
     */
    private function filters(CambioBancoSearch $search, string $termColumns, string $thirdParty): array
    {
        $where = '';
        $parameters = [];

        if ($search->term !== '') {
            $where .= " AND {$termColumns} LIKE ?";
            $parameters[] = CambioBancoSearch::contains($search->term);
        }

        if ($search->thirdParty !== '') {
            $where .= " AND EXISTS (SELECT 1 FROM terceros AS f
                                     WHERE f.cedulanit = {$thirdParty}
                                       AND CONCAT_WS(' ', f.nombre1, f.nombre2, f.apellido1, f.apellido2, f.razonsocial, f.cedulanit) LIKE ?)";
            $parameters[] = CambioBancoSearch::contains($search->thirdParty);
        }

        return [$where, $parameters];
    }

    /**
     * @param  list<scalar>  $parameters
     */
    private function count(string $from, array $parameters): int
    {
        return (int) (Query::select($this->connection, "SELECT COUNT(*) AS total {$from}", $parameters)[0]['total'] ?? 0);
    }

    /**
     * LIMIT takes the page's integers directly: a bound string is not a
     * valid LIMIT argument.
     */
    private function limit(Pagination $pagination): string
    {
        return $pagination->perPage === null ? '' : " LIMIT {$pagination->offset()}, {$pagination->perPage}";
    }
}

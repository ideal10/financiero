<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Pagination;
use App\Query;
use mysqli;

/**
 * The SQL pieces the bank change repositories of collections share: the
 * search filters, the count, the page and the third party's name. The
 * class using it holds the connection.
 *
 * @property-read mysqli $connection
 */
trait CambioBancoQueries
{
    /**
     * The full name of the third party in $column, as buscatercero() builds it.
     */
    private function thirdPartyName(string $column): string
    {
        return "(SELECT CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))
                   FROM terceros AS t WHERE t.cedulanit = {$column} LIMIT 1)";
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

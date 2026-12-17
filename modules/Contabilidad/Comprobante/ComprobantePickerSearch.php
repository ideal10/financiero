<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Pagination;
use App\Query;
use mysqli;

/**
 * The account and third party pickers of the voucher screens: one page of
 * the matches, searched as the legacy ComprobanteModel searched them.
 */
final class ComprobantePickerSearch
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Active NICSP accounts whose code or name contains $term (every one when
     * it is empty), in code order.
     *
     * @param  int|null  $perPage  null lists every match on one page
     * @return array{rows: list<array{code: string, name: string, nature: string, type: string}>, pagination: Pagination}
     */
    public function accounts(string $term, ?int $perPage, int $page): array
    {
        $where = "estado = 'S'";
        $parameters = [];
        if ($term !== '') {
            $where .= ' AND (cuenta LIKE ? OR nombre LIKE ?)';
            $parameters = ['%'.$term.'%', '%'.strtoupper($term).'%'];
        }

        $total = (int) Query::select($this->connection, "SELECT COUNT(*) AS total FROM cuentasnicsp WHERE {$where}", $parameters)[0]['total'];
        $pagination = new Pagination($total, $page, $perPage);

        $rows = Query::select(
            $this->connection,
            "SELECT cuenta, nombre, naturaleza, tipo FROM cuentasnicsp WHERE {$where} ORDER BY cuenta{$this->limit($pagination)}",
            $parameters,
        );

        return [
            'rows' => array_map(
                fn (array $row): array => [
                    'code' => (string) $row['cuenta'],
                    'name' => (string) $row['nombre'],
                    'nature' => (string) $row['naturaleza'],
                    'type' => (string) $row['tipo'],
                ],
                $rows,
            ),
            'pagination' => $pagination,
        ];
    }

    /**
     * Third parties, whatever their status, whose document starts with $term
     * or whose name contains it, in table order. The name is the company
     * name, else the four name parts.
     *
     * @param  int|null  $perPage  null lists every match on one page
     * @return array{rows: list<array{document: string, name: string|null}>, pagination: Pagination}
     */
    public function thirdParties(string $term, ?int $perPage, int $page): array
    {
        $where = "cedulanit LIKE ? OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE ?";
        $parameters = [$term.'%', '%'.$term.'%'];

        $total = (int) Query::select($this->connection, "SELECT COUNT(*) AS total FROM terceros WHERE {$where}", $parameters)[0]['total'];
        $pagination = new Pagination($total, $page, $perPage);

        $rows = Query::select(
            $this->connection,
            "SELECT cedulanit, CASE WHEN razonsocial IS NULL OR razonsocial = ''
                    THEN CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2)
                    ELSE razonsocial END AS nombre
               FROM terceros WHERE {$where}{$this->limit($pagination)}",
            $parameters,
        );

        return [
            'rows' => array_map(
                fn (array $row): array => ['document' => (string) $row['cedulanit'], 'name' => $row['nombre'] === null ? null : (string) $row['nombre']],
                $rows,
            ),
            'pagination' => $pagination,
        ];
    }

    private function limit(Pagination $pagination): string
    {
        return $pagination->perPage === null ? '' : " LIMIT {$pagination->offset()}, {$pagination->perPage}";
    }
}

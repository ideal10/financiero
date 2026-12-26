<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use Modules\Tesoreria\Tercero\TerceroRecord;
use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The account and third party pickers of the voucher screens: one page of
 * the matches, searched as the legacy ComprobanteModel searched them.
 */
final class ComprobantePickerSearch
{
    public function __construct(private readonly Connection $db)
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
        $matches = fn (): Builder => $this->db->table('cuentasnicsp')
            ->where('estado', 'S')
            ->when($term !== '', fn (Builder $query): Builder => $query->where(
                fn (Builder $match): Builder => $match->where('cuenta', 'like', '%'.$term.'%')->orWhere('nombre', 'like', '%'.strtoupper($term).'%'),
            ));

        $total = (int) $matches()->selectRaw('COUNT(*) AS total')->get()->first()->total;
        $pagination = new Pagination($total, $page, $perPage);

        $rows = $this->limit($matches()->select('cuenta', 'nombre', 'naturaleza', 'tipo')->orderBy('cuenta'), $pagination)
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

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
     * or whose name contains it, in table order, named by
     * TerceroRecord::name().
     *
     * @param  int|null  $perPage  null lists every match on one page
     * @return array{rows: list<array{document: string, name: string}>, pagination: Pagination}
     */
    public function thirdParties(string $term, ?int $perPage, int $page): array
    {
        $matches = fn (): Builder => $this->db->table('terceros')
            ->where('cedulanit', 'like', $term.'%')
            ->orWhereRaw("CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE ?", ['%'.$term.'%']);

        $total = (int) $matches()->selectRaw('COUNT(*) AS total')->get()->first()->total;
        $pagination = new Pagination($total, $page, $perPage);

        $rows = $this->limit(
            $matches()->select(['cedulanit', ...TerceroRecord::NAME_COLUMNS]),
            $pagination,
        )
            ->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        return [
            'rows' => array_map(
                fn (array $row): array => ['document' => (string) $row['cedulanit'], 'name' => TerceroRecord::name($row)],
                $rows,
            ),
            'pagination' => $pagination,
        ];
    }

    private function limit(Builder $query, Pagination $pagination): Builder
    {
        return $pagination->perPage === null ? $query : $query->offset($pagination->offset())->limit($pagination->perPage);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee los embargos registrados (`teso_notificacion_embargo`).
 */
final readonly class NotificacionEmbargoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página, del último registrado al primero, y cuántos son.
     *
     * @return array{rows: list<array<string, mixed>>, total: int}  Embargo::toArray() y third_party_name
     */
    public function search(NotificacionEmbargoSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('e.estado', $search->status);
        }
        $total = (clone $query)->count();

        $query->selectRaw('e.*, '.TerceroRecord::nameSql('t').' AS nombre_tercero')->orderByDesc('e.id');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }
        $rows = $query->get()->map(static fn (object $row): array => [...Embargo::fromRow($row)->toArray(), 'third_party_name' => (string) $row->nombre_tercero])->all();

        return ['rows' => array_values($rows), 'total' => $total];
    }

    /**
     * Cuántos hay en cada estado, con los demás filtros de la búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(NotificacionEmbargoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(Embargo::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('e.estado, COUNT(*) AS total, SUM(e.limite) AS valor')->groupBy('e.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->valor, 2)];
        }

        return $totals;
    }

    public function find(int $number): ?Embargo
    {
        $row = $this->db->table(Embargo::TABLE)->where('id', $number)->first();

        return $row === null ? null : Embargo::fromRow($row);
    }

    public function thirdPartyName(string $document): string
    {
        $row = $this->db->table('terceros')->where('cedulanit', $document)->first(TerceroRecord::NAME_COLUMNS);

        return $row === null ? '' : TerceroRecord::name($row);
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table(Embargo::TABLE)->where('id', '<', $number)->max('id');
        $next = $this->db->table(Embargo::TABLE)->where('id', '>', $number)->min('id');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * Los embargos sin levantar de un tercero, del último al primero.
     *
     * @return list<Embargo>
     */
    public function activeOf(string $thirdParty): array
    {
        if ($thirdParty === '') {
            return [];
        }

        return array_values($this->db->table(Embargo::TABLE)->where('cedula', $thirdParty)->where('estado', Embargo::ACTIVE)->orderByDesc('id')->get()
            ->map(static fn (object $row): Embargo => Embargo::fromRow($row))->all());
    }

    /**
     * Lo que conviene saber del tercero antes de obligarle o pagarle; no impide guardar.
     *
     * @return list<string>
     */
    public function notices(string $thirdParty): array
    {
        return array_map(static fn (Embargo $embargo): string => $embargo->notice(), $this->activeOf($thirdParty));
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(NotificacionEmbargoSearch $search): Builder
    {
        // `terceros` es latin1 y esta tabla no: sin convertir, no usa su índice.
        $query = $this->db->table(Embargo::TABLE.' as e')->leftJoin('terceros as t', 't.cedulanit', '=', $this->db->raw('CONVERT(e.cedula USING latin1)'));
        if ($search->number !== null) {
            return $query->where('e.id', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('e.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('e.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('e.limite = ROUND(?, 2)', [$search->value]);
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static function (Builder $any) use ($like): void {
                foreach (['e.cedula', 'e.entidad', 'e.oficio', 'e.proceso', 'e.concepto'] as $column) {
                    $any->orWhere($column, 'like', $like);
                }
                $any->orWhereRaw(TerceroRecord::nameSql('t').' LIKE ?', [$like]);
            });
        }

        return $query;
    }
}

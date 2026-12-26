<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use App\Identity\User;
use App\Identity\UserDirectory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los cierres de caja guardados (`tesocierrecaja`) y sus ingresos
 * (`tesocierrecajadetalle`).
 */
final readonly class CierreCajaRepository
{
    private const string DIFFERENCE = 'ROUND(c.totalconteo - c.totrecaudo, 2)';

    public function __construct(
        private Connection $db,
        private UserDirectory $users,
    ) {
    }

    /**
     * Una página, del último día cerrado al primero, y cuántos son.
     *
     * @return array{rows: list<array{number: int, date: string, recorded_on: string, cash: float, bank: float, collected: float, counted: float, difference: float, user: string, observation: string, status: string, status_label: string}>, total: int}
     */
    public function search(CierreCajaSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->where('c.estado', $search->status);
        }
        $total = (clone $query)->count();

        $query->select('c.*')->orderByDesc('c.fechacierre')->orderByDesc('c.id_cierre');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        $rows = $query->get()->all();
        $names = $this->userNames(array_map(static fn (object $row): string => (string) $row->usuario, $rows));

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->id_cierre,
                'date' => (string) $row->fechacierre,
                'recorded_on' => (string) $row->fecha,
                'cash' => round((float) $row->totefectivo, 2),
                'bank' => round((float) $row->totbancos, 2),
                'collected' => round((float) $row->totrecaudo, 2),
                'counted' => round((float) $row->totalconteo, 2),
                'difference' => round((float) $row->totalconteo - (float) $row->totrecaudo, 2),
                'user' => $names[$row->usuario] ?? (string) $row->usuario,
                'observation' => (string) $row->observacion,
                'status' => (string) $row->estado,
                'status_label' => CierreCajaDetail::STATUSES[$row->estado] ?? (string) $row->estado,
            ], $rows),
            'total' => $total,
        ];
    }

    /**
     * Cuántos hay en cada estado y cuánto se recaudó, con los demás filtros de
     * la búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(CierreCajaSearch $search): array
    {
        $totals = array_fill_keys(array_keys(CierreCajaDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('c.estado, COUNT(*) AS total, SUM(c.totrecaudo) AS amount')->groupBy('c.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    /**
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesocierrecaja')->where('id_cierre', '<', $number)->max('id_cierre');
        $next = $this->db->table('tesocierrecaja')->where('id_cierre', '>', $number)->min('id_cierre');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    public function find(int $number): ?CierreCajaDetail
    {
        $row = $this->db->table('tesocierrecaja as c')->where('c.id_cierre', $number)->first();
        if ($row === null) {
            return null;
        }
        $incomes = $this->db->table('tesocierrecajadetalle')->where('id_cierre', $number)->orderBy('ingreso')->get();

        return new CierreCajaDetail(
            $number,
            (string) $row->fechacierre,
            (string) $row->fecha,
            (string) $row->vigencia,
            (string) $row->estado,
            (float) $row->billetes,
            (float) $row->monedas,
            (float) $row->cheques,
            (float) $row->consignaciones,
            round((float) $row->totrecaudo, 2),
            round((float) $row->totefectivo, 2),
            round((float) $row->totbancos, 2),
            round((float) $row->totpredial, 2),
            round((float) $row->totindustria, 2),
            round((float) $row->tototros, 2),
            $this->userNames([(string) $row->usuario])[$row->usuario] ?? (string) $row->usuario,
            (string) $row->observacion,
            $incomes->map(static fn (object $income): array => [
                'code' => (string) $income->ingreso,
                'name' => trim((string) $income->nombreingreso),
                'value' => (float) $income->valor,
            ])->all(),
        );
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(CierreCajaSearch $search): Builder
    {
        $query = $this->db->table('tesocierrecaja as c');
        if ($search->number !== null) {
            return $query->where('c.id_cierre', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('c.fechacierre', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('c.fechacierre', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(c.totrecaudo, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->balance !== '') {
            $query->whereRaw(self::DIFFERENCE.($search->balance === '1' ? ' <> 0' : ' = 0'));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $documents = $this->documentsOfUsersNamed($search->text);
            $query->where(static fn (Builder $any): Builder => $any
                ->where('c.observacion', 'like', $like)
                ->orWhereIn('c.usuario', $documents)
                ->orWhereExists(static fn (Builder $q): Builder => $q->from('tesocierrecajadetalle as d')->selectRaw('1')->whereColumn('d.id_cierre', 'c.id_cierre')
                    ->where(static fn (Builder $income): Builder => $income->where('d.nombreingreso', 'like', $like)->orWhere('d.ingreso', $search->text))));
        }

        return $query;
    }

    /**
     * Quienes han hecho cierres y cuyo nombre contiene el texto.
     *
     * @return list<string>
     */
    private function documentsOfUsersNamed(string $text): array
    {
        $names = $this->userNames($this->db->table('tesocierrecaja')->distinct()->pluck('usuario')->map(strval(...))->all());

        return array_map(strval(...), array_keys(array_filter($names, static fn (string $name): bool => mb_stripos($name, $text) !== false)));
    }

    /**
     * El nombre de cada uno; el que ya no existe no sale.
     *
     * @param  array<array-key, string>  $documents
     * @return array<array-key, string>  por documento
     */
    private function userNames(array $documents): array
    {
        $documents = array_values(array_unique(array_filter($documents, static fn (string $document): bool => $document !== '')));

        return $documents === [] ? [] : array_map(static fn (User $user): string => $user->displayName, $this->users->manyByDocuments($documents));
    }
}

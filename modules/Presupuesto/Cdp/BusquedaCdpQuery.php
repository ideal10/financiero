<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The CDP search of ccp-cdp-buscar.php (selectSearch() and saldoCdp() of
 * presupuesto_ccpet/models/CertificadoDisponiblePresupuestalModel.php).
 *
 * Kept quirks, each with a test:
 * - every year is searched; the list is ordered by number, newest first;
 * - the text matches the number and the requester exactly and the purpose
 *   in part; the number filter matches any part of the number;
 * - the balance is the CDP's 201 lines minus its 4xx lines, minus, for each
 *   201 RP header of the same year pointing at it, that RP's 201 lines minus
 *   its 4xx lines, with no date or state filter.
 *
 * Deliberate differences, each with a test: the text is one condition (the
 * legacy OR escaped the type, date, number and state filters, so reversal
 * rows and other years showed up), and the total counts every filter (the
 * legacy count ignored the number and state).
 */
final readonly class BusquedaCdpQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{rows: list<CdpEncontrado>, total: int}
     */
    public function search(BusquedaCdpFilters $filters): array
    {
        $total = $this->filtered($filters)->count();
        $query = $this->filtered($filters)
            ->select(['vigencia', 'consvigencia', 'fecha', 'valor', 'estado', 'solicita', 'objeto', 'saldo'])
            ->orderByDesc('consvigencia')
            ->orderByDesc('vigencia');
        if ($filters->perPage !== null) {
            $query->forPage($filters->page, $filters->perPage);
        }
        $headers = $query->get()->all();

        $balances = $this->balances(array_map(fn (object $row): array => [(string) $row->vigencia, (int) $row->consvigencia], $headers));
        $rows = [];
        foreach ($headers as $row) {
            $balance = $balances[$row->vigencia.'|'.$row->consvigencia] ?? 0.0;
            $rows[] = new CdpEncontrado(
                (string) $row->vigencia,
                (int) $row->consvigencia,
                date('d/m/Y', (int) strtotime((string) $row->fecha)),
                round((float) $row->valor, 2),
                (string) $row->estado,
                (string) $row->solicita,
                (string) $row->objeto,
                (float) $row->saldo,
                round($balance, 2),
                $balance == 0,
            );
        }

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * The unrounded balance of one CDP.
     */
    public function balance(string $fiscalYear, int $number): float
    {
        return $this->balances([[$fiscalYear, $number]])[$fiscalYear.'|'.$number] ?? 0.0;
    }

    /**
     * The unrounded balances, keyed "year|number", added up in the legacy
     * order: the CDP's 201 total, less its 4xx total, less each RP's 201
     * total, plus each RP's 4xx total.
     *
     * @param  list<array{0: string, 1: int}>  $cdps
     * @return array<string, float>
     */
    private function balances(array $cdps): array
    {
        if ($cdps === []) {
            return [];
        }
        $years = array_values(array_unique(array_column($cdps, 0)));
        $numbers = array_values(array_unique(array_column($cdps, 1)));

        $balances = [];
        foreach ($cdps as [$year, $number]) {
            $balances[$year.'|'.$number] = 0.0;
        }

        $lines = $this->db->table('ccpetcdp_detalle')
            ->selectRaw("vigencia, consvigencia, SUM(CASE WHEN tipo_mov = '201' THEN valor END) AS created, SUM(CASE WHEN tipo_mov LIKE '4%' THEN valor END) AS reversed")
            ->whereIn('vigencia', $years)->whereIn('consvigencia', $numbers)
            ->groupBy('vigencia', 'consvigencia')
            ->get();
        foreach ($lines as $row) {
            $key = $row->vigencia.'|'.$row->consvigencia;
            if (isset($balances[$key])) {
                $balances[$key] = (float) ($row->created ?? 0) - (float) ($row->reversed ?? 0);
            }
        }

        $rps = $this->db->table('ccpetrp as r')
            ->selectRaw("r.vigencia, r.idcdp,
                (SELECT SUM(d.valor) FROM ccpetrp_detalle d WHERE d.consvigencia = r.consvigencia AND d.vigencia = r.vigencia AND d.tipo_mov = '201') AS created,
                (SELECT SUM(d.valor) FROM ccpetrp_detalle d WHERE d.consvigencia = r.consvigencia AND d.vigencia = r.vigencia AND d.tipo_mov LIKE '4%') AS reversed")
            ->where('r.tipo_mov', '201')
            ->whereIn('r.vigencia', $years)->whereIn('r.idcdp', $numbers)
            ->get();
        $used = [];
        foreach ($rps as $row) {
            $key = $row->vigencia.'|'.$row->idcdp;
            $used[$key] = ($used[$key] ?? 0.0) + (float) ($row->created ?? 0);
            $used[$key] -= (float) ($row->reversed ?? 0);
        }
        foreach ($used as $key => $value) {
            if (isset($balances[$key])) {
                $balances[$key] -= $value;
            }
        }

        return $balances;
    }

    private function filtered(BusquedaCdpFilters $filters): Builder
    {
        $query = $this->db->table('ccpetcdp')->where('tipo_mov', '201');
        if ($filters->dateFrom !== null && $filters->dateTo !== null) {
            $query->whereBetween('fecha', [$filters->dateFrom, $filters->dateTo]);
        }
        if ($filters->text !== '') {
            $text = $filters->text;
            $query->where(fn (Builder $where) => $where
                ->where('consvigencia', $text)
                ->orWhere('objeto', 'like', '%'.$text.'%')
                ->orWhere('solicita', $text));
        }
        if ($filters->number !== '') {
            $query->where('consvigencia', 'like', '%'.$filters->number.'%');
        }
        if ($filters->status !== '') {
            $query->where('estado', $filters->status);
        }

        return $query;
    }
}

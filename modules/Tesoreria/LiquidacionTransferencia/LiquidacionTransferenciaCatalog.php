<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

use Illuminate\Database\Connection;
use Modules\Tesoreria\RecaudoTransferencia\ConceptoCuentaQuery;
use Modules\Tesoreria\RecaudoTransferencia\IngresoPresupuestoQuery;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;

/**
 * What the transfer settlement screen reads to be filled in and to book the
 * settlement: the incomes of its picker as HelperTesoreria::getParametrosIngresos()
 * listed them, the budget sections, the cost center of a section
 * (getCentroCosto()), the lines of an income (getIngresosDet()) and the
 * accounts of a concept (getConceptoDet()).
 *
 * Kept on purpose, each with a test:
 * - the picker lists the active incomes, the ones without a numeric code first;
 *   an income is usable when it books nothing in the budget (it is of third
 *   parties or does not affect the budget) or has an account and a source;
 * - a simple income (S) offers the sources of `tesoingresos_fuentes`, a
 *   compound one (C) its lines, each with its percentage and budget section;
 * - the accounts of a concept are the newest version of each side
 *   (getConceptoDet() meant to filter by the date of the document but its
 *   comparison is always true), whatever the date of the settlement;
 * - a budget section without a cost center books on '01'.
 *
 * Fixed on purpose (docs/es/tesoreria/liquidacion-transferencia.md): the legacy
 * picker listed the lines of a compound income of every vigencia, which doubled
 * the settlement for an income that has several; only the latest vigencia that
 * has lines is used, as the voucher does.
 */
final class LiquidacionTransferenciaCatalog
{
    public const string DEFAULT_COST_CENTER = '01';

    private readonly IngresoPresupuestoQuery $incomeLines;

    private readonly RetencionPagoCatalog $shared;

    public function __construct(private readonly Connection $db)
    {
        $this->incomeLines = new IngresoPresupuestoQuery($db);
        $this->shared = new RetencionPagoCatalog($db);
    }

    /**
     * The active incomes the picker offers. `accounted` is "Contabilizar
     * liquidación" (`gravado`): only an income with S gets voucher lines, so a
     * blank one counts as not accounted.
     *
     * @return list<array{code: string, name: string, type: string, accounted: bool, usable: bool, sources: list<array{code: string, name: string, percentage: string, section: string}>}>
     */
    public function incomes(): array
    {
        $incomes = $this->db->table('tesoingresos')->where('estado', 'S')
            ->orderByRaw("(codigo REGEXP '^[0-9]+\$') ASC, CASE WHEN codigo REGEXP '^[0-9]+\$' THEN CAST(codigo AS UNSIGNED) ELSE 0 END, codigo")
            ->get(['codigo', 'nombre', 'tipo', 'is_cuenta', 'is_tercero', 'gravado'])->all();

        $withBudget = array_values(array_filter($incomes, static fn (object $income): bool => self::postsToBudget($income)));
        $codes = array_map(static fn (object $income): string => (string) $income->codigo, $withBudget);
        $accounts = $this->countsByCode('tesoingresos_det', $codes, 'cuentapres');
        $simpleSources = $this->simpleSources(array_filter($withBudget, static fn (object $income): bool => $income->tipo === 'S'));
        $compoundLines = $this->compoundSources(array_filter($withBudget, static fn (object $income): bool => $income->tipo !== 'S'));

        $picker = [];
        foreach ($incomes as $income) {
            $code = (string) $income->codigo;
            $key = mb_strtolower($code);
            $sources = [];
            $usable = false;
            if (self::postsToBudget($income)) {
                $sources = $income->tipo === 'S' ? ($simpleSources['sources'][$key] ?? []) : ($compoundLines[$key] ?? []);
                $count = $income->tipo === 'S' ? ($simpleSources['count'][$key] ?? 0) : count($sources);
                $usable = ($accounts[$key] ?? 0) > 0 && $count > 0;
            } elseif ((int) $income->is_cuenta === 1 || (int) $income->is_tercero === 1) {
                $usable = true;
            }
            $picker[] = ['code' => $code, 'name' => (string) $income->nombre, 'type' => (string) $income->tipo, 'accounted' => $income->gravado === 'S', 'usable' => $usable, 'sources' => $sources];
        }

        return $picker;
    }

    /**
     * The name of an income (active or not), null when there is none.
     */
    public function incomeName(string $code): ?string
    {
        $name = $this->db->table('tesoingresos')->where('codigo', $code)->value('nombre');

        return $name === null ? null : (string) $name;
    }

    /**
     * The name of a source (the first `ccpet_fuentes_cuipo` row with that
     * code), null when there is none.
     */
    public function sourceName(string $code): ?string
    {
        $name = $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $code)->orderBy('id')->value('nombre');

        return $name === null ? null : (string) $name;
    }

    /**
     * The active budget sections.
     *
     * @return list<array{code: string, name: string}>
     */
    public function sections(): array
    {
        return $this->shared->sections();
    }

    /**
     * The cost center of a budget section: the first
     * `centrocostos_seccionpresupuestal` row of it, '01' when it has none.
     */
    public function costCenterOf(string $section): string
    {
        $costCenter = $this->db->table('centrocostos_seccionpresupuestal')->where('id_sp', $section)->value('id_cc');

        return $costCenter === null ? self::DEFAULT_COST_CENTER : (string) $costCenter;
    }

    /**
     * The accounting lines of an income, with its `contabiliza` flag (see
     * IngresoPresupuestoQuery).
     *
     * @return list<array<string, mixed>>
     */
    public function incomeLines(string $income): array
    {
        return $this->incomeLines->latestVigenciaLines($income);
    }

    /**
     * The debit row and the credit row (in that order, each only if there is
     * one) of the newest version of a concept of module 4, type C, for a cost
     * center, as getConceptoDet() returned them.
     *
     * @return list<array<string, mixed>>
     */
    public function conceptAccounts(string $concept, string $costCenter): array
    {
        $rows = [];
        foreach (['debito', 'credito'] as $side) {
            $row = $this->db->table('conceptoscontables_det')
                ->where('estado', 'S')->where('modulo', '4')->where('codigo', $concept)->where('tipo', 'C')->where('cc', $costCenter)
                ->where($side, 'S')
                ->orderByDesc('fechainicial')->orderByDesc('id_det')
                ->first();
            if ($row !== null) {
                $rows[] = (array) $row;
            }
        }

        return $rows;
    }

    /**
     * Las cuentas del concepto vigentes en una fecha (ver ConceptoCuentaQuery),
     * con que contabiliza el recaudo de transferencia.
     *
     * @return list<array<string, mixed>>
     */
    public function conceptAccountsOn(string $concept, string $costCenter, string $date): array
    {
        return (new ConceptoCuentaQuery($this->db))->inForceOn($concept, 4, 'C', $costCenter, $date);
    }

    /**
     * Whether an income books in the budget: it is not of third parties and
     * affects it, or it is of third parties but compound.
     */
    private static function postsToBudget(object $income): bool
    {
        return (int) $income->is_cuenta === 2 && ((int) $income->is_tercero === 2 || ((int) $income->is_tercero === 1 && $income->tipo === 'C'));
    }

    /**
     * The rows of $table for each code, counted on $column, keyed by the
     * lowercase code (the column's collation ignores case).
     *
     * @param  list<string>  $codes
     * @return array<string, int>
     */
    private function countsByCode(string $table, array $codes, string $column): array
    {
        if ($codes === []) {
            return [];
        }
        $counts = [];
        foreach ($this->db->table($table)->whereIn('codigo', $codes)->selectRaw("codigo, COUNT({$column}) AS total")->groupBy('codigo')->get() as $row) {
            $counts[mb_strtolower((string) $row->codigo)] = (int) $row->total;
        }

        return $counts;
    }

    /**
     * The sources of simple incomes: the active `tesoingresos_fuentes` rows,
     * named by the first `ccpet_fuentes_cuipo` row of the source (the ones
     * without a name are not offered, but count).
     *
     * @param  iterable<object>  $incomes
     * @return array{sources: array<string, list<array{code: string, name: string, percentage: string, section: string}>>, count: array<string, int>}
     */
    private function simpleSources(iterable $incomes): array
    {
        $codes = array_map(static fn (object $income): string => (string) $income->codigo, [...$incomes]);
        if ($codes === []) {
            return ['sources' => [], 'count' => []];
        }
        $rows = $this->db->table('tesoingresos_fuentes')->whereIn('codigo', $codes)->where('estado', 'S')->orderBy('id')->get(['codigo', 'fuente']);
        $names = $this->sourceNames(array_map(static fn (object $row): string => (string) $row->fuente, $rows->all()));

        $sources = [];
        $count = [];
        foreach ($rows as $row) {
            $key = mb_strtolower((string) $row->codigo);
            $count[$key] = ($count[$key] ?? 0) + 1;
            $name = $names[mb_strtolower((string) $row->fuente)] ?? null;
            if ($name !== null) {
                $sources[$key][] = ['code' => (string) $row->fuente, 'name' => $name, 'percentage' => '', 'section' => ''];
            }
        }

        return ['sources' => $sources, 'count' => $count];
    }

    /**
     * The lines of compound incomes (latest vigencia that has any), each as a
     * source with its percentage and budget section; a line whose source has
     * no name offers a blank source.
     *
     * @param  iterable<object>  $incomes
     * @return array<string, list<array{code: string, name: string, percentage: string, section: string}>>
     */
    private function compoundSources(iterable $incomes): array
    {
        $codes = array_map(static fn (object $income): string => (string) $income->codigo, [...$incomes]);
        if ($codes === []) {
            return [];
        }
        $rows = $this->db->table('tesoingresos_det')->whereIn('codigo', $codes)->where('estado', 'S')->orderBy('id_det')->get(['codigo', 'porcentaje', 'fuente', 'seccion', 'vigencia']);
        $latest = [];
        foreach ($rows as $row) {
            $key = mb_strtolower((string) $row->codigo);
            $latest[$key] = max($latest[$key] ?? '', (string) $row->vigencia);
        }
        $names = $this->sourceNames(array_map(static fn (object $row): string => (string) $row->fuente, $rows->all()));

        $lines = [];
        foreach ($rows as $row) {
            $key = mb_strtolower((string) $row->codigo);
            if ((string) $row->vigencia !== $latest[$key]) {
                continue;
            }
            $name = $names[mb_strtolower((string) $row->fuente)] ?? null;
            $lines[$key][] = [
                'code' => $name === null ? '' : (string) $row->fuente,
                'name' => $name ?? '',
                'percentage' => (string) $row->porcentaje,
                'section' => (string) $row->seccion,
            ];
        }

        return $lines;
    }

    /**
     * The name of each source, by lowercase code.
     *
     * @param  list<string>  $codes
     * @return array<string, string>
     */
    private function sourceNames(array $codes): array
    {
        $codes = array_values(array_filter(array_unique($codes), static fn (string $code): bool => $code !== ''));
        if ($codes === []) {
            return [];
        }
        $names = [];
        foreach ($this->db->table('ccpet_fuentes_cuipo')->whereIn('codigo_fuente', $codes)->orderBy('id')->get(['codigo_fuente', 'nombre']) as $row) {
            $names[mb_strtolower((string) $row->codigo_fuente)] ??= (string) $row->nombre;
        }

        return $names;
    }
}

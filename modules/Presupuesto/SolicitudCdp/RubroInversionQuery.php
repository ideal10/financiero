<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use Illuminate\Database\Connection;

/**
 * The investment budget lines a CDP request may ask for, a page at a time,
 * as HelperPaginacion::rubrosInversion() listed them for the request
 * screen's project picker: every combination of project, source, budget
 * section, expense validity, payment method, indicator and goal found in the
 * projects' appropriation, transfers, additions and reductions, for active
 * projects of the fiscal year.
 *
 * Kept quirks, each with a test:
 * - the keyword matches the start of the project's code or name, or of the
 *   source;
 * - a goal of '0' is read as no goal;
 * - the newest project comes first;
 * - the names come from the first sector, program, product and indicator
 *   whose code starts with the line's.
 *
 * The balance shown is the one the request validates (SaldoSolicitudQuery);
 * it matched the legacy picker's in all 152 lines of 2026 when the screen
 * was migrated.
 */
final readonly class RubroInversionQuery
{
    private const string LINES = <<<'SQL'
        SELECT cap.id, cap.codigo, cap.nombre, pp.codproyecto AS proyecto_id, cap.vigencia AS vigencia_proyecto, pp.id_fuente AS fuente,
            cap.idunidadej AS seccion, pp.vigencia_gasto AS vigencia, pp.medio_pago AS pago, pp.indicador_producto AS indicador,
            IF(pp.metas IS NULL OR TRIM(pp.metas) = '' OR TRIM(pp.metas) = '0', '', TRIM(pp.metas)) AS meta
        FROM ccpproyectospresupuesto_presupuesto pp JOIN ccpproyectospresupuesto cap ON cap.id = pp.codproyecto
        UNION ALL
        SELECT cap.id, cap.codigo, cap.nombre, cap.id, pp.vigencia, pp.fuente, pp.seccion_presupuestal, pp.codigo_vigenciag, pp.medio_pago,
            pp.programatico, IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta))
        FROM ccpet_traslados pp JOIN ccpproyectospresupuesto cap ON cap.codigo = pp.bpim
        UNION ALL
        SELECT cap.id, cap.codigo, cap.nombre, cap.id, pp.vigencia, pp.fuente, pp.seccion_presupuestal, pp.codigo_vigenciag, pp.medio_pago,
            pp.programatico, IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta))
        FROM ccpet_adiciones pp JOIN ccpproyectospresupuesto cap ON cap.codigo = pp.bpim
        UNION ALL
        SELECT cap.id, cap.codigo, cap.nombre, cap.id, pp.vigencia, pp.fuente, pp.seccion_presupuestal, pp.codigo_vigenciag, pp.medio_pago,
            pp.programatico, IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta))
        FROM ccpet_reducciones pp JOIN ccpproyectospresupuesto cap ON cap.codigo = pp.bpim
        SQL;

    public function __construct(private Connection $db, private SaldoSolicitudQuery $balances)
    {
    }

    /**
     * @param  int|null  $perPage  null for every line
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(string $fiscalYear, string $keyword = '', string $sector = '', string $program = '', string $product = '', ?int $perPage = 25, int $page = 1): array
    {
        $where = "cp.estado = 'S' AND (cpp.codigo LIKE ? OR cpp.nombre LIKE ? OR cpp.fuente LIKE ?) AND cp.vigencia = ? AND cpp.vigencia_proyecto = ?";
        $bindings = [$keyword.'%', $keyword.'%', $keyword.'%', $fiscalYear, $fiscalYear];
        foreach ([[2, $sector], [4, $program], [7, $product]] as [$length, $code]) {
            if ($code !== '') {
                $where .= " AND SUBSTR(cpp.indicador, 1, {$length}) = ?";
                $bindings[] = $code;
            }
        }
        $from = '('.self::LINES.') cpp
            LEFT JOIN ccpproyectospresupuesto cp ON cp.id = cpp.proyecto_id
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cpp.seccion
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = cpp.vigencia
            WHERE '.$where.'
            GROUP BY cpp.codigo, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago, cpp.indicador, cpp.meta';

        $total = (int) ($this->db->selectOne("SELECT COUNT(*) AS total FROM (SELECT 1 FROM {$from}) t", $bindings)->total ?? 0);
        $limit = $perPage === null ? '' : ' LIMIT '.max(0, ($page - 1) * $perPage).', '.$perPage;
        $rows = $this->db->select(
            "SELECT DISTINCT cpp.id, cpp.codigo, cpp.nombre, cpp.indicador, cpp.fuente, cpp.seccion, secp.nombre AS nombre_seccion,
                cpp.vigencia, cpp.pago, cpp.meta, vig.nombre AS nombre_vigencia
            FROM {$from}
            ORDER BY cpp.id DESC, cpp.codigo, cpp.indicador, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago, cpp.meta{$limit}",
            $bindings,
        );

        return ['rows' => array_map(fn (object $row): array => $this->line($row, $fiscalYear), $rows), 'total' => $total];
    }

    /**
     * The sectors, programs and products of the project bank, for the
     * picker's filters.
     *
     * @return array{sectors: list<array{code: string, name: string}>, programs: list<array{code: string, name: string, sector: string}>, products: list<array{code: string, name: string, program: string}>}
     */
    public function filters(): array
    {
        $sectors = $this->db->table('plan_banco_proyectos as cab')
            ->join('plan_pdt as pdt', 'cab.pdt_id', '=', 'pdt.id')
            ->join('ccpetprogramas as pro', 'cab.programa', '=', 'pro.codigo')
            ->join('ccpetsectores as se', 'cab.sector', '=', 'se.codigo')
            ->selectRaw('cab.sector AS code, MIN(se.nombre) AS name')
            ->groupBy('cab.sector')->orderBy('cab.sector')->get();
        $programs = $this->db->table('plan_banco_proyectos as cab')
            ->join('plan_pdt as pdt', 'cab.pdt_id', '=', 'pdt.id')
            ->join('ccpetprogramas as pro', 'cab.programa', '=', 'pro.codigo')
            ->selectRaw('MIN(cab.sector) AS sector, cab.programa AS code, MIN(pro.nombre) AS name')
            ->groupBy('cab.programa')->orderBy('sector')->get();
        $products = $this->db->table('plan_banco_proyectos as cab')
            ->join('plan_banco_proyectos_det as det', 'det.banco_proyecto_id', '=', 'cab.id')
            ->join('plan_pdt as pdt', 'cab.pdt_id', '=', 'pdt.id')
            ->join('ccpetprogramas as pro', 'cab.programa', '=', 'pro.codigo')
            ->join('ccpetsectores as se', 'cab.sector', '=', 'se.codigo')
            ->join('ccpetproductos as cpro', 'cpro.cod_producto', '=', $this->db->raw('SUBSTR(det.indicador, 1, 7)'))
            ->selectRaw('MIN(cab.programa) AS program, SUBSTR(det.indicador, 1, 7) AS code, MIN(cpro.producto) AS name')
            ->groupByRaw('SUBSTR(det.indicador, 1, 7)')->orderByRaw('MIN(cab.sector)')->get();

        return [
            'sectors' => $sectors->map(fn ($row): array => ['code' => (string) $row->code, 'name' => (string) $row->name])->values()->all(),
            'programs' => $programs->map(fn ($row): array => ['code' => (string) $row->code, 'name' => (string) $row->name, 'sector' => (string) $row->sector])->values()->all(),
            'products' => $products->map(fn ($row): array => ['code' => (string) $row->code, 'name' => (string) $row->name, 'program' => (string) $row->program])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function line(object $row, string $fiscalYear): array
    {
        $indicator = (string) $row->indicador;
        $sector = substr($indicator, 0, 2);
        $program = substr($indicator, 0, 4);
        $product = substr($indicator, 0, 7);
        $goal = (string) $row->meta === '0' ? '' : (string) $row->meta;
        $line = new LineaSolicitud(
            budgetSection: (string) $row->seccion,
            paymentMethod: (string) $row->pago,
            expenseValidity: (string) $row->vigencia,
            account: '',
            source: (string) $row->fuente,
            cpc: '',
            value: 0,
            program: $indicator,
            project: (string) $row->codigo,
            projectId: (int) $row->id,
            goal: $goal,
        );

        return [
            'projectId' => (int) $row->id,
            'project' => (string) $row->codigo,
            'projectName' => (string) $row->nombre,
            'sector' => $sector,
            'sectorName' => $this->firstName('ccpetsectores', 'codigo', 'nombre', $sector, latestVersion: true),
            'program' => $program,
            'programName' => $this->firstName('ccpetprogramas', 'codigo', 'nombre', $program, latestVersion: true),
            'product' => $product,
            'productName' => $this->firstName('ccpetproductos', 'cod_producto', 'producto', $product),
            'indicator' => $indicator,
            'indicatorName' => $this->firstName('ccpetproductos', 'codigo_indicador', 'indicador_producto', $indicator),
            'goal' => $goal,
            'goalName' => $this->goalName((string) $row->codigo, $indicator, $goal),
            'budgetSection' => (string) $row->seccion,
            'budgetSectionName' => (string) $row->nombre_seccion,
            'source' => (string) $row->fuente,
            'sourceName' => $this->firstName('ccpet_fuentes_cuipo', 'codigo_fuente', 'nombre', (string) $row->fuente, version: '1'),
            'expenseValidity' => (string) $row->vigencia,
            'expenseValidityName' => (string) $row->nombre_vigencia,
            'paymentMethod' => (string) $row->pago,
            'balance' => $this->balances->balance($line, $fiscalYear),
        ];
    }

    private function firstName(string $table, string $codeColumn, string $nameColumn, string $code, bool $latestVersion = false, ?string $version = null): string
    {
        $query = $this->db->table($table)->where($codeColumn, 'like', $code.'%');
        if ($latestVersion) {
            $query->where('version', $this->db->table($table)->max('version'));
        }
        if ($version !== null) {
            $query->where('version', $version);
        }

        return (string) ($query->value($nameColumn) ?? '');
    }

    /**
     * The goal's name in the development plan, as getPlanNombreMeta() read it.
     */
    private function goalName(string $project, string $indicator, string $goal): string
    {
        if ($goal === '') {
            return '';
        }

        return (string) ($this->db->table('plan_inscripcion_proyectos as cab')
            ->join('plan_banco_proyectos as pro', 'pro.id', '=', 'cab.banco_proyecto_id')
            ->join('plan_indicativo_cab as ind', 'ind.pdt_id', '=', 'pro.pdt_id')
            ->join('plan_indicativo_det_metas as det', 'ind.id', '=', 'det.plan_id')
            ->where('pro.bpin', $project)
            ->where('det.indicador', $indicator)
            ->where('det.codigo', $goal)
            ->value('det.nombre') ?? '');
    }
}

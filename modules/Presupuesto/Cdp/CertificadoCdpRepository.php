<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Reads a budget availability certificate (CDP) for printing: its CDP
 * request (`plan_solicitud_cdp` and its detail) or, for CDPs made without
 * one, its own detail (`ccpetcdp_detalle`), with the names of every code
 * and the budget head who certifies it, through the query builder. A query
 * that fails reads as no rows, as the legacy page's did.
 *
 * A reversal (401, 402) prints its own lines and values from
 * `ccpetcdp_detalle`, never the request's, and its amount leaves out the
 * future-year commitments, as master's fix 334944e3e of cdpPdf.php does
 * (before it, a reversal printed the request's lines with the screen's
 * values by position).
 */
final class CertificadoCdpRepository
{
    /** The `pptofirmas.id_comprobante` of CDPs. */
    private const string SIGNATURE_DOCUMENT = '6';

    private const string NOT_APPLICABLE = 'NO APLICA';

    private const array CONTRACT_TYPES = [
        1 => 'OBRA',
        2 => 'CONSULTORA DE SERVICIO',
        3 => 'SUMINISTRO Y/O COMPRAVENTA',
        4 => 'PRESTACIÓN DE SERVICIOS',
    ];

    public function __construct(private readonly Connection $db)
    {
    }

    public function certificate(CdpPrintRequest $print): CertificadoCdp
    {
        $requestId = (int) ($this->value(
            $this->db->table('ccpet_solicitud_cdp')->select('id_solicitud_cdp')->where('consecutivo', $print->number)->where('vigencia', $print->fiscalYear),
            $print->number !== '',
        ) ?? 0);
        $request = $this->first($this->db->table('plan_solicitud_cdp')->where('id', $requestId));

        $budgetType = $request['tipo_presupuesto'] ?? 0;
        $documentType = $request['tipo_contrato_o_acto'] ?? 0;
        $sectorCode = '';
        $sectorName = '';
        $expenseType = '';
        if ($budgetType == 1) {
            $expenseType = mb_strtoupper((string) $this->value(
                $this->db->table('cuentasccpet')->select('nombre')->where('codigo', (string) ($request['tipo_gasto'] ?? ''))->where('nivel', 3)->where('version', $this->budgetVersion()),
            ));
        } elseif ($budgetType == 2) {
            $sectorCode = (string) ($request['sector'] ?? '');
            $sectorName = mb_strtoupper((string) $this->value($this->db->table('ccpetsectores')->select('nombre')->where('codigo', $sectorCode)));
        }

        [$procurementPlan, $procurementMethod] = $this->procurementPlan($request['id_paa'] ?? 0);
        [$sectoralDetails, $sectoralExpenses] = $this->sectoralCodes($sectorCode, $requestId);

        $names = [];
        $operatingLines = $this->operatingLines($print, $requestId, $names);
        $investmentLines = $this->investmentLines($print, $requestId, $names);
        $futureYears = ($request['total_vigencia_futura'] ?? 0) > 0 ? $this->futureYears($request, $requestId) : null;

        $actDate = $request['fecha_acto'] ?? '';
        if ($actDate) {
            $parts = explode('-', (string) $actDate);
            $actDate = ($parts[2] ?? '').'/'.($parts[1] ?? '').'/'.$parts[0];
        }

        return new CertificadoCdp(
            number: $print->number,
            date: $print->printedDate(),
            expiryDate: $print->expiryDate(),
            fiscalYear: $print->fiscalYear,
            amount: $this->amount($print, $requestId) + ($print->isReversal() ? 0.0 : (float) ($request['total_vigencia_futura'] ?? 0)),
            certifier: $this->certifier($print->fiscalYear),
            validityType: $this->validityType($print, $requestId),
            procurementPlan: $procurementPlan,
            procurementMethod: $procurementMethod,
            budgetType: (int) $budgetType,
            expenseType: $expenseType,
            sectorCode: $sectorCode,
            sectorName: $sectorName,
            isContract: $documentType == 1,
            contractType: $documentType == 1 ? (self::CONTRACT_TYPES[(int) ($request['tipo_contrato'] ?? 0)] ?? 'OTRO') : '',
            actNumber: (string) ($request['numero_acto'] ?? ''),
            actDate: (string) $actDate,
            purpose: $print->purpose,
            section: 'ADMINISTRACIÓN CENTRAL',
            sectionComponent: (string) $this->value(
                $this->db->table('plan_solicitud_cdp_det as s')
                    ->select('d.nombre')
                    ->join('pptoseccion_presupuestal as d', 's.dependencia', '=', 'd.id_seccion_presupuestal')
                    ->where('s.id_solicitud_cdp', $requestId)
                    ->limit(1),
            ),
            dependency: $print->requestingArea,
            operatingLines: $operatingLines,
            investmentLines: $investmentLines,
            futureYears: $futureYears,
            items: $this->items($print, $requestId, $names),
            sectoralDetails: $sectoralDetails,
            sectoralExpenses: $sectoralExpenses,
            madeBy: (string) $this->value($this->db->table('usuarios')->select('nom_usu')->where('usu_usu', $print->madeByLogin)),
        );
    }

    /**
     * The expense validity's name: the request detail's, or the CDP
     * detail's when the request has none.
     */
    private function validityType(CdpPrintRequest $print, int $requestId): string
    {
        $row = $this->first($this->db->table('plan_solicitud_cdp_det')->select('id_vig_gasto')->where('id_solicitud_cdp', $requestId)->limit(1));
        if ($row === []) {
            $row = $this->first(
                $this->cdpLines($print)->select('codigo_vigenciag')->limit(1),
                $print->number !== '',
            );
        }
        $validityId = $row['id_vig_gasto'] ?? $row['codigo_vigenciag'] ?? 0;

        return (string) $this->value($this->db->table('ccpet_vigenciadelgasto')->select('nombre')->where('id', $validityId));
    }

    /**
     * The request detail's total, or the CDP detail's when the request has
     * none or a reversal is printed.
     */
    private function amount(CdpPrintRequest $print, int $requestId): float
    {
        $total = $print->isReversal() ? null : $this->value($this->db->table('plan_solicitud_cdp_det')->selectRaw('SUM(valor)')->where('id_solicitud_cdp', $requestId));
        if (empty($total)) {
            $total = $this->value(
                $this->cdpLines($print)->selectRaw('SUM(valor)'),
                $print->number !== '',
            );
        }

        return (float) ($total ?? 0);
    }

    /**
     * The procurement plan code and its selection method, "NO APLICA" when
     * the request has no plan.
     *
     * @return array{string, string}
     */
    private function procurementPlan(mixed $planId): array
    {
        if ($planId == 0) {
            return [self::NOT_APPLICABLE, self::NOT_APPLICABLE];
        }

        $plan = $this->first(
            $this->db->table('contraplancompras as p')
                ->select('p.codplan', 'm.nombre')
                ->join('plan_modalidad_seleccion as m', 'p.modalidad', '=', 'm.codigo')
                ->where('p.id', $planId)
                ->where('p.estado', 'S'),
        );

        return [
            (string) ($plan['codplan'] ?? self::NOT_APPLICABLE),
            isset($plan['nombre']) ? mb_strtoupper(self::withoutAccents((string) $plan['nombre'])) : self::NOT_APPLICABLE,
        ];
    }

    /**
     * The budget head who certifies CDPs in the fiscal year: the holder of
     * the highest position configured to sign them.
     */
    private function certifier(string $fiscalYear): Signatory
    {
        $positionId = $this->value(
            $this->db->table('pptofirmas')
                ->select('id_cargo')
                ->where('id_comprobante', self::SIGNATURE_DOCUMENT)
                ->where('vigencia', $fiscalYear)
                ->orderByDesc('id_cargo'),
        ) ?? 0;
        $position = (string) $this->value($this->db->table('planaccargos')->select('nombrecargo')->where('codpadre', 1)->where('codcargo', $positionId));
        $document = (string) $this->value($this->db->table('planestructura_terceros')->select('cedulanit')->where('codcargo', $positionId)->where('estado', 'S'));
        $name = (string) $this->value($this->db->table('terceros')->selectRaw("CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2)")->where('cedulanit', $document));

        return new Signatory(mb_strtoupper((string) preg_replace('/\s+/', ' ', trim($name))), $position);
    }

    /**
     * The health (19) and education (22) sectors' sectoral detail and
     * sectoral expense codes.
     *
     * @return array{list<array{code: string, name: string}>, list<array{code: string, name: string}>}
     */
    private function sectoralCodes(string $sectorCode, int $requestId): array
    {
        if ($sectorCode != 19 && $sectorCode != 22) {
            return [[], []];
        }

        $rows = $this->rows(
            $this->db->table('plan_solicitud_cdp_det as det')
                ->select('co.codigo as codigo_sectorial', 'co.concepto as nombre_sectorial', 'ga.codigo as codigo_gasto', 'ga.concepto as nombre_gasto', 'det.id_detalle_sectorial as sectorial_detalle', 'det.id_sectorial_gasto as sectorial_gasto')
                ->leftJoin('ppto_codigos_sectoriales as co', 'det.id_detalle_sectorial', '=', 'co.codigo')
                ->leftJoin('cuipo_sec_prog_gastos as ga', 'det.id_sectorial_gasto', '=', 'ga.codigo')
                ->where('det.id_solicitud_cdp', $requestId),
        );

        $details = fn (array $row): array => ['code' => (string) $row['codigo_sectorial'], 'name' => (string) $row['nombre_sectorial']];
        $expenses = fn (array $row): array => ['code' => (string) $row['codigo_gasto'], 'name' => (string) $row['nombre_gasto']];

        if ($sectorCode == 22) {
            return [array_map($details, $rows), []];
        }

        return [
            array_values(array_map($details, array_filter($rows, fn (array $row): bool => $row['sectorial_detalle'] != 0))),
            array_values(array_map($expenses, array_filter($rows, fn (array $row): bool => $row['sectorial_gasto'] != 0))),
        ];
    }

    /**
     * The operating budget lines with the names of each level of their
     * account; records the names of their accounts and sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>
     */
    private function operatingLines(CdpPrintRequest $print, int $requestId, array &$names): array
    {
        $rows = $print->isReversal() ? [] : $this->rows($this->db->table('plan_solicitud_cdp_det')->select('cuenta', 'cpc', 'fuente', 'valor')->where('id_solicitud_cdp', $requestId)->where('indicador', ''));
        if ($rows === []) {
            $rows = $this->rows(
                $this->cdpLines($print)
                    ->select('cuenta', 'productoservicio as cpc', 'fuente', 'valor')
                    ->where(fn (Builder $query) => $query->where('indicador_producto', '')->orWhereNull('indicador_producto'))
                    ->orderBy('cuenta'),
                $print->number !== '',
            );
        }

        $version = $this->budgetVersion();
        $lines = [];
        foreach ($rows as $row) {
            $account = (string) $row['cuenta'];
            $levels = [];
            foreach ([3, 5, 8, 11] as $length) {
                $code = substr($account, 0, $length);
                $levels[] = $code.' - '.$this->accountName($version, $code);
            }
            $accountName = $this->accountName($version, $account);
            $sourceName = $this->sourceName((string) $row['fuente']);
            $cpcName = ! empty($row['cpc']) ? $this->cpcName((string) $row['cpc']) : '';

            if (substr($account, 0, 3) != '2.3') {
                $names[$account] = $accountName;
                $names[(string) $row['fuente']] = $sourceName;
            }

            $lines[] = [
                'budgetType' => $levels[0],
                'expenseType' => $levels[1],
                'expenseDivision' => $levels[2],
                'expenseSubdivision' => $levels[3],
                'account' => "{$account} - {$accountName}",
                'cpc' => $row['cpc'].' - '.$cpcName,
                'source' => $row['fuente'].' - '.$sourceName,
                'value' => (float) ($row['valor'] ?? 0),
            ];
        }

        return $lines;
    }

    /**
     * The investment budget lines with the names of their programmatic
     * chain; records the names of their accounts, projects, goals and
     * sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>
     */
    private function investmentLines(CdpPrintRequest $print, int $requestId, array &$names): array
    {
        $rows = $print->isReversal() ? [] : $this->rows(
            $this->db->table('plan_solicitud_cdp_det as s')
                ->select('s.indicador as codIndicador', 'b.codigo as bpin', 's.fuente as codFuente', 's.cuenta', 's.valor', 's.meta')
                ->leftJoin('ccpproyectospresupuesto as b', 's.id_bpin', '=', 'b.id')
                ->where('s.id_solicitud_cdp', $requestId)
                ->where('s.indicador', '!=', ''),
        );
        if ($rows === []) {
            $rows = $this->rows(
                $this->cdpLines($print)
                    ->select('indicador_producto as codIndicador', 'bpim as bpin', 'fuente as codFuente', 'cuenta', 'valor', 'meta')
                    ->where('indicador_producto', '!=', '')
                    ->orderBy('cuenta'),
                $print->number !== '',
            );
        }

        $version = $this->budgetVersion();
        $lines = [];
        foreach ($rows as $row) {
            $indicator = (string) ($row['codIndicador'] ?? '');
            $bpin = (string) ($row['bpin'] ?? '');
            $sector = substr($indicator, 0, 2);
            $programCode = substr($indicator, 0, 4);
            $program = $this->first($this->db->table('ccpetprogramas')->select('nombre', 'codigo_subprograma', 'nombre_subprograma')->where('codigo', 'like', $programCode));
            $productCode = substr($indicator, 0, 7);
            $projectName = (string) $this->value($this->db->table('ccpproyectospresupuesto')->select('nombre')->where('codigo', $bpin)->where('vigencia', $print->fiscalYear));
            $sourceName = $this->sourceName((string) $row['codFuente']);
            $goalName = ! empty($row['meta']) ? $this->goalName($print->fiscalYear, $bpin, $indicator, (string) $row['meta']) : '';
            $accountName = $this->accountName($version, (string) $row['cuenta']);

            $names[(string) $row['cuenta']] = $accountName;
            $names[$bpin] = $projectName;
            $names[(string) $row['meta']] = $goalName;
            $names[(string) $row['codFuente']] = $sourceName;

            $lines[] = [
                'sector' => $sector.' - '.$this->value($this->db->table('ccpetsectores')->select('nombre')->where('codigo', $sector)),
                'program' => $programCode.' - '.($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => $productCode.' - '.$this->value($this->db->table('ccpetproductos')->distinct()->select('producto')->where('cod_producto', 'like', $productCode)),
                'indicator' => $row['codIndicador'].' - '.$this->value($this->db->table('ccpetproductos')->select('indicador_producto')->where('codigo_indicador', 'like', $indicator)),
                'bpin' => $row['bpin'].' - '.$projectName,
                'goal' => $row['meta'].' - '.$goalName,
                'source' => $row['codFuente'].' - '.$sourceName,
                'account' => (string) $row['cuenta'],
                'value' => (float) ($row['valor'] ?? 0),
            ];
        }

        return $lines;
    }

    /**
     * The future-year commitments of the request.
     *
     * @param  array<string, mixed>  $request
     * @return array{agreementNumber: string, purpose: string, total: float, rows: list<array{year: string, sector: string, source: string, project: string, value: float}>}
     */
    private function futureYears(array $request, int $requestId): array
    {
        return [
            'agreementNumber' => (string) ($request['numero_vigencia_futura'] ?? ''),
            'purpose' => (string) ($request['objeto_vigencia_futura'] ?? ''),
            'total' => (float) ($request['total'] ?? 0),
            'rows' => array_map(fn (array $row): array => [
                'year' => (string) ($row['vigencia'] ?? ''),
                'sector' => (string) ($row['sector'] ?? ''),
                'source' => (string) ($row['fuente'] ?? ''),
                'project' => (string) ($row['proyecto'] ?? ''),
                'value' => (float) ($row['valor'] ?? 0),
            ], $this->rows($this->db->table('plan_solicitud_cdp_vigencias_futuras')->where('solicitud_id', $requestId))),
        ];
    }

    /**
     * The budget items the CDP reserves, coded and described as the
     * entity's item format (`configbasica.formato_rubro`) asks, with the
     * lines of the same item added up.
     *
     * @param  array<string, string>  $names
     * @return list<array{code: string, description: string, value: float}>
     */
    private function items(CdpPrintRequest $print, int $requestId, array $names): array
    {
        $rows = $print->isReversal() ? [] : $this->rows(
            $this->db->table('plan_solicitud_cdp_det as s')
                ->select('s.cuenta', 's.fuente as codFuente', 's.indicador as codIndicador', 'b.codigo as bpin', 's.valor', 's.meta')
                ->leftJoin('ccpproyectospresupuesto as b', 's.id_bpin', '=', 'b.id')
                ->where('s.id_solicitud_cdp', $requestId)
                ->orderBy('s.cuenta'),
        );
        if ($rows === []) {
            $rows = $this->rows(
                $this->cdpLines($print)
                    ->select('cuenta', 'fuente as codFuente', 'indicador_producto as codIndicador', 'bpim as bpin', 'valor', 'meta', 'seccion_presupuestal', 'codigo_vigenciag', 'medio_pago')
                    ->orderBy('cuenta'),
                $print->number !== '',
            );
        }

        $format = $this->value($this->db->table('configbasica')->select('formato_rubro')->where('estado', 'S')) ?? '';
        $items = [];
        foreach ($rows as $key => $row) {
            $code = '';
            $description = '';
            $source = (string) $row['codFuente'];
            if (empty($row['codIndicador'])) {
                $code = $row['cuenta'].'-'.$source;
                $description = ($names[(string) $row['cuenta']] ?? '')." - {$source} ".($names[$source] ?? '');
            } elseif ($row['codIndicador'] != '') {
                $indicator = (string) $row['codIndicador'];
                if ($format == 2) {
                    $section = isset($row['seccion_presupuestal']) ? trim(substr((string) $row['seccion_presupuestal'], 0, 2)) : substr($print->budgetSections[$key] ?? '', 0, 2);
                    $validity = isset($row['codigo_vigenciag']) ? trim(substr((string) $row['codigo_vigenciag'], 0, 1)) : substr($print->expenseValidities[$key] ?? '', 0, 1);
                    $paymentMeans = isset($row['medio_pago']) ? (string) $row['medio_pago'] : ($print->paymentMeans[$key] ?? '');
                    $code = "{$indicator}-{$row['bpin']}-{$source}-{$section}-{$validity}-{$paymentMeans}";
                    $description = $names[(string) $row['bpin']] ?? '';
                } else {
                    $subprogram = (string) $this->value($this->db->table('ccpetprogramas')->select('codigo_subprograma')->where('codigo', 'like', substr($indicator, 0, 4)));
                    $program = substr($indicator, 0, 2).'.'.substr($indicator, 2, 2).".{$subprogram}.".substr($indicator, 4, 3).'.'.substr($indicator, 7, 2);
                    $description = 'Proyecto: '.($names[(string) $row['bpin']] ?? '').' - Meta: '.($names[(string) $row['meta']] ?? '')." - {$source} ".($names[$source] ?? '');
                    $code = $row['meta'] == ''
                        ? "{$program}-{$row['bpin']}-{$source}"
                        : "{$program}-{$row['bpin']}-{$row['meta']}-{$source}";
                }
            }

            $items[$code] ??= ['code' => (string) $code, 'description' => $description, 'value' => 0.0];
            $items[$code]['value'] += (float) $row['valor'];
        }

        return array_values($items);
    }

    private function sourceName(string $source): string
    {
        return (string) $this->value($this->db->table('ccpet_fuentes_cuipo')->select('nombre')->where('codigo_fuente', $source));
    }

    /**
     * The CDP's own detail lines of the movement printed.
     */
    private function cdpLines(CdpPrintRequest $print): Builder
    {
        return $this->db->table('ccpetcdp_detalle')
            ->where('consvigencia', $print->number)
            ->where('vigencia', $print->fiscalYear)
            ->where('tipo_mov', $print->movementType);
    }

    /**
     * An account's name in the CCPET version, followed by its auxiliary's
     * when the code carries one ("2.1.1.01-01").
     */
    private function accountName(mixed $version, string $account): string
    {
        $parts = explode('-', $account);
        $name = (string) $this->value($this->db->table('cuentasccpet')->select('nombre')->where('codigo', $parts[0])->where('version', $version));

        if (! empty($parts[1])) {
            return $name.' '.$this->value(
                $this->db->table('cuentasccpet')->select('nombre_auxiliar')->where('codigo', $parts[0])->where('codigo_auxiliar', $parts[1])->where('version', $version),
            );
        }

        return $name;
    }

    /**
     * The name of a CPC product: a transportable good below 5, a service
     * from 5 on.
     */
    private function cpcName(string $cpc): string
    {
        $table = substr($cpc, 0, 1) < 5 ? 'ccpetbienestransportables' : 'ccpetservicios';

        return (string) $this->value($this->db->table($table)->select('titulo')->where('grupo', 'like', $cpc.'%')->limit(1));
    }

    private function goalName(string $fiscalYear, string $bpin, string $indicator, string $goal): string
    {
        return (string) $this->value(
            $this->db->table('plan_inscripcion_proyectos as cab')
                ->select('det.nombre')
                ->join('plan_banco_proyectos as pro', 'pro.id', '=', 'cab.banco_proyecto_id')
                ->join('plan_indicativo_cab as ind', 'ind.pdt_id', '=', 'pro.pdt_id')
                ->join('plan_indicativo_det_metas as det', 'ind.id', '=', 'det.plan_id')
                ->where('cab.vigencia', $fiscalYear)
                ->where('pro.bpin', $bpin)
                ->where('det.indicador', $indicator)
                ->where('det.codigo', $goal),
            $fiscalYear !== '',
        );
    }

    private function budgetVersion(): mixed
    {
        return $this->value($this->db->table('cuentasccpet')->selectRaw('MAX(version)')) ?? 1;
    }

    /**
     * The text without accents, ñ, ç and the punctuation , . ; : (as the
     * legacy replaceChar()).
     */
    private static function withoutAccents(string $text): string
    {
        return str_replace(
            ['Á', 'À', 'Â', 'Ä', 'á', 'à', 'ä', 'â', 'ª', 'É', 'È', 'Ê', 'Ë', 'é', 'è', 'ë', 'ê', 'Í', 'Ì', 'Ï', 'Î', 'í', 'ì', 'ï', 'î',
                'Ó', 'Ò', 'Ö', 'Ô', 'ó', 'ò', 'ö', 'ô', 'Ú', 'Ù', 'Û', 'Ü', 'ú', 'ù', 'ü', 'û', 'Ñ', 'ñ', 'Ç', 'ç', ',', '.', ';', ':'],
            ['A', 'A', 'A', 'A', 'a', 'a', 'a', 'a', 'a', 'E', 'E', 'E', 'E', 'e', 'e', 'e', 'e', 'I', 'I', 'I', 'I', 'i', 'i', 'i', 'i',
                'O', 'O', 'O', 'O', 'o', 'o', 'o', 'o', 'U', 'U', 'U', 'U', 'u', 'u', 'u', 'u', 'N', 'n', 'C', 'c', '', '', '', ''],
            $text,
        );
    }

    /**
     * The first column of the first row, or null when there is none.
     *
     * @param  bool  $when  false to skip the query (a legacy query that
     *                      could not run with an empty value)
     */
    private function value(Builder $query, bool $when = true): mixed
    {
        $row = $this->first($query, $when);

        return $row === [] ? null : reset($row);
    }

    /**
     * @return array<string, mixed>
     */
    private function first(Builder $query, bool $when = true): array
    {
        return $this->rows($query, $when)[0] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query, bool $when = true): array
    {
        if (! $when) {
            return [];
        }

        try {
            return $query->get()->map(fn (object $row): array => (array) $row)->all();
        } catch (QueryException) {
            return [];
        }
    }
}

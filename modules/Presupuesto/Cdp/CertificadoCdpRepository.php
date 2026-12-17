<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Pdf\Signatory;
use App\Query;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Reads a budget availability certificate (CDP) for printing: its CDP
 * request (`plan_solicitud_cdp` and its detail) or, for CDPs made without
 * one, its own detail (`ccpetcdp_detalle`), with the names of every code
 * and the budget head who certifies it. Every query is a prepared
 * statement; a query that fails reads as no rows, as the legacy page's did.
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

    public function __construct(private readonly mysqli $connection)
    {
    }

    public function certificate(CdpPrintRequest $print): CertificadoCdp
    {
        $requestId = (int) ($this->value('SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = ? AND vigencia = ?', [$print->number, $print->fiscalYear], $print->number !== '') ?? 0);
        $request = $this->first('SELECT * FROM plan_solicitud_cdp WHERE id = ?', [$requestId]);

        $budgetType = $request['tipo_presupuesto'] ?? 0;
        $documentType = $request['tipo_contrato_o_acto'] ?? 0;
        $sectorCode = '';
        $sectorName = '';
        $expenseType = '';
        if ($budgetType == 1) {
            $expenseType = mb_strtoupper((string) $this->value(
                'SELECT nombre FROM cuentasccpet WHERE codigo = ? AND nivel = 3 AND version = ?',
                [(string) ($request['tipo_gasto'] ?? ''), $this->budgetVersion()],
            ));
        } elseif ($budgetType == 2) {
            $sectorCode = (string) ($request['sector'] ?? '');
            $sectorName = mb_strtoupper((string) $this->value('SELECT nombre FROM ccpetsectores WHERE codigo = ?', [$sectorCode]));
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
            amount: $this->amount($print, $requestId) + (float) ($request['total_vigencia_futura'] ?? 0),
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
                'SELECT d.nombre
                   FROM plan_solicitud_cdp_det AS s
                  INNER JOIN pptoseccion_presupuestal AS d ON s.dependencia = d.id_seccion_presupuestal
                  WHERE s.id_solicitud_cdp = ? LIMIT 1',
                [$requestId],
            ),
            dependency: $print->requestingArea,
            operatingLines: $operatingLines,
            investmentLines: $investmentLines,
            futureYears: $futureYears,
            items: $this->items($print, $requestId, $names),
            sectoralDetails: $sectoralDetails,
            sectoralExpenses: $sectoralExpenses,
            madeBy: (string) $this->value('SELECT nom_usu FROM usuarios WHERE usu_usu = ?', [$print->madeByLogin]),
        );
    }

    /**
     * The expense validity's name: the request detail's, or the CDP
     * detail's when the request has none.
     */
    private function validityType(CdpPrintRequest $print, int $requestId): string
    {
        $row = $this->first('SELECT id_vig_gasto FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = ? LIMIT 1', [$requestId]);
        if ($row === []) {
            $row = $this->first(
                'SELECT codigo_vigenciag FROM ccpetcdp_detalle WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = ? LIMIT 1',
                [$print->number, $print->fiscalYear, $print->movementType],
                $print->number !== '',
            );
        }
        $validityId = $row['id_vig_gasto'] ?? $row['codigo_vigenciag'] ?? 0;

        return (string) $this->value('SELECT nombre FROM ccpet_vigenciadelgasto WHERE id = ?', [$validityId]);
    }

    /**
     * The request detail's total, or the CDP detail's when the request has
     * none.
     */
    private function amount(CdpPrintRequest $print, int $requestId): float
    {
        $total = $this->value('SELECT SUM(valor) FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = ?', [$requestId]);
        if (empty($total)) {
            $total = $this->value(
                'SELECT SUM(valor) FROM ccpetcdp_detalle WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = ?',
                [$print->number, $print->fiscalYear, $print->movementType],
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
            "SELECT p.codplan, m.nombre
               FROM contraplancompras AS p
              INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo
              WHERE p.id = ? AND p.estado = 'S'",
            [$planId],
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
            'SELECT id_cargo FROM pptofirmas WHERE id_comprobante = ? AND vigencia = ? ORDER BY id_cargo DESC',
            [self::SIGNATURE_DOCUMENT, $fiscalYear],
        ) ?? 0;
        $position = (string) $this->value('SELECT nombrecargo FROM planaccargos WHERE codpadre = 1 AND codcargo = ?', [$positionId]);
        $document = (string) $this->value("SELECT cedulanit FROM planestructura_terceros WHERE codcargo = ? AND estado = 'S'", [$positionId]);
        $name = (string) $this->value("SELECT CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) FROM terceros WHERE cedulanit = ?", [$document]);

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
            'SELECT co.codigo AS codigo_sectorial, co.concepto AS nombre_sectorial,
                    ga.codigo AS codigo_gasto, ga.concepto AS nombre_gasto,
                    det.id_detalle_sectorial AS sectorial_detalle, det.id_sectorial_gasto AS sectorial_gasto
               FROM plan_solicitud_cdp_det det
               LEFT JOIN ppto_codigos_sectoriales co ON det.id_detalle_sectorial = co.codigo
               LEFT JOIN cuipo_sec_prog_gastos ga ON det.id_sectorial_gasto = ga.codigo
              WHERE det.id_solicitud_cdp = ?',
            [$requestId],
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
        $rows = $this->rows("SELECT cuenta, cpc, fuente, valor FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = ? AND indicador = ''", [$requestId]);
        if ($rows === []) {
            $rows = $this->rows(
                "SELECT cuenta, productoservicio AS cpc, fuente, valor
                   FROM ccpetcdp_detalle
                  WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = ? AND (indicador_producto = '' OR indicador_producto IS NULL)",
                [$print->number, $print->fiscalYear, $print->movementType],
                $print->number !== '',
            );
        }

        $version = $this->budgetVersion();
        $lines = [];
        foreach ($rows as $key => $row) {
            $account = (string) $row['cuenta'];
            $levels = [];
            foreach ([3, 5, 8, 11] as $length) {
                $code = substr($account, 0, $length);
                $levels[] = $code.' - '.$this->accountName($version, $code);
            }
            $accountName = $this->accountName($version, $account);
            $sourceName = (string) $this->value('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [(string) $row['fuente']]);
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
                'value' => (float) ($print->isReversal() ? ($print->lineValues[$key] ?? 0) : ($row['valor'] ?? 0)),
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
        $rows = $this->rows(
            "SELECT s.indicador AS codIndicador, b.codigo AS bpin, s.fuente AS codFuente, s.cuenta, s.valor, s.meta
               FROM plan_solicitud_cdp_det AS s
               LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id
              WHERE s.id_solicitud_cdp = ? AND s.indicador != ''",
            [$requestId],
        );
        if ($rows === []) {
            $rows = $this->rows(
                "SELECT indicador_producto AS codIndicador, bpim AS bpin, fuente AS codFuente, cuenta, valor, meta
                   FROM ccpetcdp_detalle
                  WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = ? AND indicador_producto != ''",
                [$print->number, $print->fiscalYear, $print->movementType],
                $print->number !== '',
            );
        }

        $version = $this->budgetVersion();
        $lines = [];
        foreach ($rows as $key => $row) {
            $indicator = (string) ($row['codIndicador'] ?? '');
            $bpin = (string) ($row['bpin'] ?? '');
            $sector = substr($indicator, 0, 2);
            $programCode = substr($indicator, 0, 4);
            $program = $this->first('SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [$programCode]);
            $productCode = substr($indicator, 0, 7);
            $projectName = (string) $this->value('SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = ? AND vigencia = ?', [$bpin, $print->fiscalYear]);
            $sourceName = (string) $this->value('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [(string) $row['codFuente']]);
            $goalName = ! empty($row['meta']) ? $this->goalName($print->fiscalYear, $bpin, $indicator, (string) $row['meta']) : '';
            $accountName = $this->accountName($version, (string) $row['cuenta']);

            $names[(string) $row['cuenta']] = $accountName;
            $names[$bpin] = $projectName;
            $names[(string) $row['meta']] = $goalName;
            $names[(string) $row['codFuente']] = $sourceName;

            $lines[] = [
                'sector' => $sector.' - '.$this->value('SELECT nombre FROM ccpetsectores WHERE codigo = ?', [$sector]),
                'program' => $programCode.' - '.($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => $productCode.' - '.$this->value('SELECT DISTINCT producto FROM ccpetproductos WHERE cod_producto LIKE ?', [$productCode]),
                'indicator' => $row['codIndicador'].' - '.$this->value('SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador LIKE ?', [$indicator]),
                'bpin' => $row['bpin'].' - '.$projectName,
                'goal' => $row['meta'].' - '.$goalName,
                'source' => $row['codFuente'].' - '.$sourceName,
                'account' => (string) $row['cuenta'],
                'value' => (float) ($print->isReversal() ? ($print->lineValues[$key] ?? 0) : ($row['valor'] ?? 0)),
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
            ], $this->rows('SELECT * FROM plan_solicitud_cdp_vigencias_futuras WHERE solicitud_id = ?', [$requestId])),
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
        $rows = $this->rows(
            'SELECT s.cuenta, s.fuente AS codFuente, s.indicador AS codIndicador, b.codigo AS bpin, s.valor, s.meta
               FROM plan_solicitud_cdp_det AS s
               LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id
              WHERE s.id_solicitud_cdp = ?
              ORDER BY s.cuenta',
            [$requestId],
        );
        if ($rows === []) {
            $rows = $this->rows(
                'SELECT cuenta, fuente AS codFuente, indicador_producto AS codIndicador, bpim AS bpin, valor, meta
                   FROM ccpetcdp_detalle WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = ?',
                [$print->number, $print->fiscalYear, $print->movementType],
                $print->number !== '',
            );
        }

        $format = $this->value("SELECT formato_rubro FROM configbasica WHERE estado = 'S'") ?? '';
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
                    $code = "{$indicator}-{$row['bpin']}-{$source}-".substr($print->budgetSections[$key] ?? '', 0, 2).'-'.substr($print->expenseValidities[$key] ?? '', 0, 1).'-'.($print->paymentMeans[$key] ?? '');
                    $description = $names[(string) $row['bpin']] ?? '';
                } else {
                    $subprogram = (string) $this->value('SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [substr($indicator, 0, 4)]);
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

        $items = array_values($items);
        if ($print->isReversal()) {
            foreach ($items as $position => $item) {
                $items[$position]['value'] = (float) ($print->lineValues[$position] ?? 0);
            }
        }

        return $items;
    }

    /**
     * An account's name in the CCPET version, followed by its auxiliary's
     * when the code carries one ("2.1.1.01-01").
     */
    private function accountName(mixed $version, string $account): string
    {
        $parts = explode('-', $account);
        $name = (string) $this->value('SELECT nombre FROM cuentasccpet WHERE codigo = ? AND version = ?', [$parts[0], $version]);

        if (! empty($parts[1])) {
            return $name.' '.$this->value(
                'SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = ? AND codigo_auxiliar = ? AND version = ?',
                [$parts[0], $parts[1], $version],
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

        return (string) $this->value("SELECT titulo FROM {$table} WHERE grupo LIKE CONCAT(?, '%') LIMIT 1", [$cpc]);
    }

    private function goalName(string $fiscalYear, string $bpin, string $indicator, string $goal): string
    {
        return (string) $this->value(
            'SELECT det.nombre
               FROM plan_inscripcion_proyectos cab
              INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
              INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
              INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
              WHERE cab.vigencia = ? AND pro.bpin = ? AND det.indicador = ? AND det.codigo = ?',
            [$fiscalYear, $bpin, $indicator, $goal],
            $fiscalYear !== '',
        );
    }

    private function budgetVersion(): mixed
    {
        return $this->value('SELECT MAX(version) FROM cuentasccpet') ?? 1;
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
     * @param  list<scalar|null>  $parameters
     * @param  bool  $when  false to skip the query (a legacy query that
     *                      could not run with an empty value)
     */
    private function value(string $sql, array $parameters = [], bool $when = true): mixed
    {
        $row = $this->first($sql, $parameters, $when);

        return $row === [] ? null : reset($row);
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>
     */
    private function first(string $sql, array $parameters = [], bool $when = true): array
    {
        return $this->rows($sql, $parameters, $when)[0] ?? [];
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $parameters = [], bool $when = true): array
    {
        if (! $when) {
            return [];
        }

        try {
            return Query::select($this->connection, $sql, $parameters);
        } catch (RuntimeException|mysqli_sql_exception) {
            return [];
        }
    }
}

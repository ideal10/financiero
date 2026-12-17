<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Pdf\Signatory;
use App\Query;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Reads what a CDP request prints besides the screen's fields: its detail
 * (`plan_solicitud_cdp_det`) with the names of every code, its sectoral
 * codes and future-year commitments, the spending authorizer and who made
 * it (`ccpet_auditoria`). Every query is a prepared statement; a query that
 * fails reads as no rows, as the legacy page's did.
 */
final class SolicitudCdpRepository
{
    /** The `ccpet_funciones.nombre` of CDP requests in the audit log. */
    private const string AUDIT_FUNCTION = 'Solicitud Cdp';

    /** `configbasica.orden` of municipalities, whose mayor authorizes every request. */
    private const string MUNICIPALITY = 'Mnpal';

    /** `configbasica.tipo_entidad` of entities whose office secretary authorizes, unnamed. */
    private const string REGIONAL = 'RG';

    private const array CONTRACT_TYPES = [
        1 => 'OBRA',
        2 => 'CONSULTORA DE SERVICIO',
        3 => 'SUMINISTRO Y/O COMPRAVENTA',
        4 => 'PRESTACIÓN DE SERVICIOS',
    ];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  string  $printedBy  the name of the user printing, shown as
     *                             its maker when the audit log has nobody
     * @param  string|null  $authorizerSignature  the scanned signature
     *                                            printed on the authorizer's card
     */
    public function request(SolicitudCdpPrintRequest $print, string $printedBy = '', ?string $authorizerSignature = null): SolicitudCdp
    {
        $names = [];
        $operatingLines = $this->operatingLines($print, $names);
        $investmentLines = $this->investmentLines($print, $names);
        $isContract = $print->documentType === SolicitudCdpPrintRequest::CONTRACT;
        [$sectoralDetails, $sectoralExpenses] = $this->sectoralCodes($print);
        $madeBy = (string) $this->value(
            'SELECT a.usuario
               FROM ccpet_auditoria AS a
              INNER JOIN ccpet_funciones AS f ON f.id = a.ccpet_funciones_id
              WHERE f.nombre = ? AND a.consecutivo = ?
              ORDER BY a.id
              LIMIT 1',
            [self::AUDIT_FUNCTION, $print->number],
            $print->number !== '',
        );

        return new SolicitudCdp(
            number: $print->number,
            requestDate: SolicitudCdpPrintRequest::printedDate($print->requestDate),
            expiryDate: SolicitudCdpPrintRequest::printedDate($print->expiryDate),
            fiscalYear: $print->fiscalYear(),
            requester: $print->requester(),
            authorizer: $this->authorizer($print, $authorizerSignature),
            procurementPlan: $print->procurementPlan,
            procurementMethod: $print->procurementMethod,
            budgetType: $print->budgetType,
            expenseType: $print->budgetType === SolicitudCdpPrintRequest::OPERATING ? $this->expenseType($print->expenseTypeCode) : '',
            sectorCode: $print->budgetType === SolicitudCdpPrintRequest::INVESTMENT ? $print->sectorCode : '',
            sectorName: $print->budgetType === SolicitudCdpPrintRequest::INVESTMENT ? mb_strtoupper($print->sectorName) : '',
            isContract: $isContract,
            contractType: $isContract ? (self::CONTRACT_TYPES[$print->contractType] ?? 'OTRO') : '',
            actNumber: $print->actNumber,
            actDate: SolicitudCdpPrintRequest::printedDate($print->actDate),
            purpose: $print->purpose,
            section: 'ADMINISTRACIÓN CENTRAL',
            sectionComponent: (string) $this->value(
                'SELECT d.nombre
                   FROM plan_solicitud_cdp_det AS s
                  INNER JOIN pptoseccion_presupuestal AS d ON s.dependencia = d.id_seccion_presupuestal
                  WHERE s.id_solicitud_cdp = ? LIMIT 1',
                [$print->id],
            ),
            dependency: mb_strtoupper($print->requestingArea),
            operatingLines: $operatingLines,
            investmentLines: $investmentLines,
            items: $this->items($print, $names),
            sectoralDetails: $sectoralDetails,
            sectoralExpenses: $sectoralExpenses,
            futureYears: $this->futureYears($print->id),
            madeBy: $madeBy !== '' ? $madeBy : $printedBy,
        );
    }

    /**
     * The spending authorizer: in a municipality, the mayor; elsewhere, the
     * head of the requesting area, unnamed for operating expenses, and an
     * unnamed office secretary in regional entities.
     */
    private function authorizer(SolicitudCdpPrintRequest $print, ?string $signature): Signatory
    {
        $entity = $this->first('SELECT tipo_entidad, orden FROM configbasica LIMIT 1');

        if (($entity['orden'] ?? '') === self::MUNICIPALITY) {
            $mayor = $this->first("SELECT codcargo, nombrecargo FROM planaccargos WHERE nombrecargo LIKE '%ALCALDE%' AND estado = 'S' LIMIT 1");
            $position = (string) ($mayor['nombrecargo'] ?? '');

            return new Signatory(
                $this->holderName((string) ($mayor['codcargo'] ?? '')),
                mb_strtoupper($position !== '' ? $position : 'ALCALDE'),
                $signature,
            );
        }

        if ($print->budgetType === SolicitudCdpPrintRequest::OPERATING) {
            return new Signatory('', '', $signature);
        }

        if (($entity['tipo_entidad'] ?? '') === self::REGIONAL) {
            return new Signatory('', 'SECRETARIO DE DESPACHO', $signature);
        }

        $head = $this->first(
            "SELECT codcargo, nombrecargo FROM planaccargos WHERE codpadre = 1 AND dependencia = ? AND estado = 'S' LIMIT 1",
            [$print->requestingAreaCode],
            $print->requestingAreaCode !== '',
        );

        return new Signatory($this->holderName((string) ($head['codcargo'] ?? '')), mb_strtoupper((string) ($head['nombrecargo'] ?? '')), $signature);
    }

    /**
     * The name of who holds a position, in capitals.
     */
    private function holderName(string $positionId): string
    {
        $document = (string) $this->value("SELECT cedulanit FROM planestructura_terceros WHERE codcargo = ? AND estado = 'S'", [$positionId], $positionId !== '');
        $name = (string) $this->value("SELECT CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) FROM terceros WHERE cedulanit = ?", [$document], $document !== '');

        return mb_strtoupper((string) preg_replace('/\s+/', ' ', trim($name)));
    }

    private function expenseType(string $code): string
    {
        return mb_strtoupper((string) $this->value(
            'SELECT nombre FROM cuentasccpet WHERE codigo = ? AND nivel = 3 AND version = ?',
            [$code, $this->budgetVersion()],
        ));
    }

    /**
     * The health (19) and education (22) sectors' sectoral detail and
     * sectoral expense codes, for investment requests.
     *
     * @return array{list<array{code: string, name: string}>, list<array{code: string, name: string}>}
     */
    private function sectoralCodes(SolicitudCdpPrintRequest $print): array
    {
        $sector = $print->sectorCode;
        if ($print->budgetType !== SolicitudCdpPrintRequest::INVESTMENT || ($sector != 19 && $sector != 22)) {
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
            [$print->id],
        );

        $details = fn (array $row): array => ['code' => (string) $row['codigo_sectorial'], 'name' => (string) $row['nombre_sectorial']];
        $expenses = fn (array $row): array => ['code' => (string) $row['codigo_gasto'], 'name' => (string) $row['nombre_gasto']];

        if ($sector == 22) {
            return [array_map($details, $rows), []];
        }

        return [
            array_values(array_map($details, array_filter($rows, fn (array $row): bool => $row['sectorial_detalle'] != 0))),
            array_values(array_map($expenses, array_filter($rows, fn (array $row): bool => $row['sectorial_gasto'] != 0))),
        ];
    }

    /**
     * @return array{agreementNumber: string, purpose: string, total: float, rows: list<array{year: string, sector: string, source: string, project: string, value: float}>}|null
     */
    private function futureYears(int $requestId): ?array
    {
        $request = $this->first('SELECT numero_vigencia_futura, objeto_vigencia_futura, total_vigencia_futura FROM plan_solicitud_cdp WHERE id = ?', [$requestId]);
        if ((float) ($request['total_vigencia_futura'] ?? 0) <= 0) {
            return null;
        }

        return [
            'agreementNumber' => (string) $request['numero_vigencia_futura'],
            'purpose' => (string) $request['objeto_vigencia_futura'],
            'total' => (float) $request['total_vigencia_futura'],
            'rows' => array_map(fn (array $row): array => [
                'year' => (string) $row['vigencia'],
                'sector' => (string) $row['sector'],
                'source' => (string) $row['fuente'],
                'project' => (string) $row['proyecto'],
                'value' => (float) $row['valor'],
            ], $this->rows('SELECT vigencia, sector, fuente, proyecto, valor FROM plan_solicitud_cdp_vigencias_futuras WHERE solicitud_id = ? ORDER BY id', [$requestId])),
        ];
    }

    /**
     * The operating budget lines with the names of each level of their
     * account; records the names of their accounts and sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>
     */
    private function operatingLines(SolicitudCdpPrintRequest $print, array &$names): array
    {
        $rows = $this->rows("SELECT cuenta, cpc, fuente, valor FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = ? AND indicador = '' ORDER BY id", [$print->id]);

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
            $sourceName = (string) $this->value('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [(string) $row['fuente']]);
            $cpcName = ! empty($row['cpc']) ? $this->cpcName((string) $row['cpc']) : '';

            $names[$account] = $accountName;
            $names[(string) $row['fuente']] = $sourceName;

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
     * chain; records the names of their projects, goals and sources in
     * $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>
     */
    private function investmentLines(SolicitudCdpPrintRequest $print, array &$names): array
    {
        $rows = $this->rows(
            "SELECT s.indicador, b.codigo AS bpin, s.fuente, s.cuenta, s.valor, s.meta
               FROM plan_solicitud_cdp_det AS s
               LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id
              WHERE s.id_solicitud_cdp = ? AND s.indicador != ''
              ORDER BY s.id",
            [$print->id],
        );

        $fiscalYear = $print->fiscalYear();
        $lines = [];
        foreach ($rows as $row) {
            $indicator = (string) $row['indicador'];
            $bpin = (string) ($row['bpin'] ?? '');
            $goal = (string) $row['meta'];
            $sector = substr($indicator, 0, 2);
            $programCode = substr($indicator, 0, 4);
            $program = $this->first('SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [$programCode]);
            $productCode = substr($indicator, 0, 7);
            $projectName = (string) $this->value('SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = ? AND vigencia = ?', [$bpin, $fiscalYear]);
            $sourceName = (string) $this->value('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [(string) $row['fuente']]);
            $goalName = $goal !== '' ? $this->goalName($fiscalYear, $bpin, $indicator, $goal) : '';

            $names[$bpin] = $projectName;
            $names[$goal] = $goalName;
            $names[(string) $row['fuente']] = $sourceName;

            $lines[] = [
                'sector' => $sector.' - '.$this->value('SELECT nombre FROM ccpetsectores WHERE codigo = ?', [$sector]),
                'program' => $programCode.' - '.($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => $productCode.' - '.$this->value('SELECT DISTINCT producto FROM ccpetproductos WHERE cod_producto LIKE ?', [$productCode]),
                'indicator' => $indicator.' - '.$this->value('SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador LIKE ?', [$indicator]),
                'bpin' => $bpin.' - '.$projectName,
                'goal' => $goal.' - '.$goalName,
                'source' => $row['fuente'].' - '.$sourceName,
                'account' => (string) $row['cuenta'],
                'value' => (float) ($row['valor'] ?? 0),
            ];
        }

        return $lines;
    }

    /**
     * The budget items of the request, coded and described as the entity's
     * item format (`configbasica.formato_rubro`) asks, with the lines of the
     * same item added up.
     *
     * @param  array<string, string>  $names
     * @return list<array{code: string, description: string, value: float}>
     */
    private function items(SolicitudCdpPrintRequest $print, array $names): array
    {
        $rows = $this->rows(
            'SELECT s.cuenta, s.fuente, s.indicador, b.codigo AS bpin, s.meta, s.valor, s.dependencia, v.codigo AS vigencia_gasto, s.medio_pago
               FROM plan_solicitud_cdp_det AS s
               LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id
               LEFT JOIN ccpet_vigenciadelgasto AS v ON s.id_vig_gasto = v.codigo
              WHERE s.id_solicitud_cdp = ?
              ORDER BY s.id',
            [$print->id],
        );

        $format = $this->value("SELECT formato_rubro FROM configbasica WHERE estado = 'S'") ?? '';
        $items = [];
        foreach ($rows as $row) {
            $source = (string) $row['fuente'];
            $indicator = (string) $row['indicador'];
            $bpin = (string) ($row['bpin'] ?? '');
            $goal = (string) $row['meta'];
            $sourceText = "{$source} ".($names[$source] ?? '');
            if ($indicator === '') {
                $code = $row['cuenta'].'-'.$source;
                $description = ($names[(string) $row['cuenta']] ?? '').' - '.$sourceText;
            } elseif ($format == 2) {
                $code = "{$indicator}-{$bpin}-{$source}-{$row['dependencia']}-{$row['vigencia_gasto']}-{$row['medio_pago']}";
                $description = $names[$bpin] ?? '';
            } else {
                $subprogram = (string) $this->value('SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [substr($indicator, 0, 4)]);
                $program = substr($indicator, 0, 2).'.'.substr($indicator, 2, 2).".{$subprogram}.".substr($indicator, 4, 3).'.'.substr($indicator, 7, 2);
                if ($goal !== '') {
                    $code = "{$program}-{$bpin}-{$goal}-{$source}";
                    $description = 'Proyecto: '.($names[$bpin] ?? '').' - Meta: '.($names[$goal] ?? '').' - '.$sourceText;
                } else {
                    $code = "{$program}-{$bpin}-{$source}";
                    $description = ($names[$bpin] ?? '').' - '.$sourceText;
                }
            }

            $items[$code] ??= ['code' => $code, 'description' => $description, 'value' => 0.0];
            $items[$code]['value'] += (float) $row['valor'];
        }

        return array_values($items);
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
            return $name.' - '.$this->value(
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

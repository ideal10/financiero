<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use App\Budget\Signatory;
use App\Query;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Reads what a contract registration prints besides the screen's fields:
 * its scope items (`ccp_registro_contrato_det`), the budget breakdown of its
 * CDP request (`plan_solicitud_cdp_det`, or the CDP's own detail when it has
 * no request), the CDP's budget items (`ccpetcdp_detalle`, creation
 * movement) and who registered it (`ccpet_auditoria`). Every query is a
 * prepared statement; a query that fails reads as no rows, as the legacy
 * page's did.
 */
final class ContractRegistrationRepository
{
    /** The CDP movement that creates it; reversals are not part of the registration. */
    private const string CREATION = '201';

    /** The `ccpet_funciones.nombre` of contract registrations in the audit log. */
    private const string AUDIT_FUNCTION = 'Registro Contrato';

    private const array CONTRACT_TYPES = [
        1 => 'Obra',
        2 => 'Consultora servicio',
        3 => 'Suministro y/o compraventa',
        4 => 'Prestación de servicios',
    ];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  string  $printedBy  the name of the user printing, who
     *                             certifies when the audit log does not
     *                             say who registered it
     */
    public function registration(ContractRegistrationPrintRequest $print, string $printedBy = ''): ContractRegistration
    {
        $fiscalYear = $print->fiscalYear();
        $requestId = (int) ($this->value('SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = ? AND vigencia = ?', [$print->cdpNumber, $fiscalYear], $print->cdpNumber !== '') ?? 0);

        $names = [];
        $operatingLines = $this->operatingLines($print, $requestId, $names);
        $investmentLines = $this->investmentLines($print, $requestId, $names);
        $audit = $this->audit($print->number);
        $registeredBy = (string) ($audit['usuario'] ?? '');
        $registeredById = (string) ($audit['cedula'] ?? '');
        $isContract = $print->documentType === ContractRegistrationPrintRequest::CONTRACT;

        return new ContractRegistration(
            number: $print->number,
            date: ContractRegistrationPrintRequest::printedDate($print->date),
            cdpNumber: $print->cdpNumber,
            fiscalYear: $fiscalYear,
            amount: $print->amount,
            certifier: $this->certifier($registeredBy, $registeredById, $printedBy),
            procurementPlan: $print->procurementPlan,
            procurementMethod: $print->procurementMethod,
            budgetType: (int) ($this->value('SELECT tipo_presupuesto FROM plan_solicitud_cdp WHERE id = ?', [$requestId]) ?? 0),
            isContract: $isContract,
            isAdministrativeAct: $print->documentType === ContractRegistrationPrintRequest::ADMINISTRATIVE_ACT,
            contractType: $isContract ? (self::CONTRACT_TYPES[$print->contractType] ?? 'Otro') : '',
            contractNumber: $print->contractNumber,
            actNumber: $print->actNumber,
            actDate: ContractRegistrationPrintRequest::printedDate($print->actDate),
            durationMonths: $print->durationMonths,
            durationDays: $print->durationDays,
            hasGuarantees: $print->hasGuarantees,
            contractorDocument: $print->contractorDocument,
            contractorName: $print->contractorName,
            bankAccount: $print->bankAccount,
            purpose: $print->purpose,
            paymentTerms: $print->paymentTerms,
            scope: $this->scope($print->number),
            operatingLines: $operatingLines,
            investmentLines: $investmentLines,
            items: $this->items($print, $names),
            madeBy: $registeredBy !== '' ? $registeredBy : $printedBy,
        );
    }

    /**
     * Who registered the contract, as the audit log has them, with the
     * position they hold; the user printing when the log has nobody.
     */
    private function certifier(string $registeredBy, string $registeredById, string $printedBy): Signatory
    {
        if ($registeredBy === '') {
            return new Signatory(mb_strtoupper($printedBy), '');
        }

        $position = (string) $this->value(
            "SELECT PC.nombrecargo
               FROM planaccargos AS PC
              INNER JOIN planestructura_terceros AS PT ON PC.codcargo = PT.codcargo
              WHERE PT.cedulanit = ? AND PT.estado = 'S'
              LIMIT 1",
            [$registeredById],
        );

        return new Signatory(mb_strtoupper($registeredBy), $position);
    }

    /**
     * The first audit entry of the registration (its creation).
     *
     * @return array<string, mixed>
     */
    private function audit(string $number): array
    {
        return $this->first(
            'SELECT a.usuario, a.cedula
               FROM ccpet_auditoria AS a
              INNER JOIN ccpet_funciones AS f ON f.id = a.ccpet_funciones_id
              WHERE f.nombre = ? AND a.consecutivo = ?
              ORDER BY a.id
              LIMIT 1',
            [self::AUDIT_FUNCTION, $number],
            $number !== '',
        );
    }

    /**
     * @return list<array{description: string, unit: string, quantity: float, unitValue: float, total: float}>
     */
    private function scope(string $number): array
    {
        return array_map(fn (array $row): array => [
            'description' => (string) $row['descripcion'],
            'unit' => (string) $row['unidad'],
            'quantity' => (float) $row['cantidad'],
            'unitValue' => (float) $row['valor_unitario'],
            'total' => (float) $row['valor_total'],
        ], $this->rows(
            'SELECT descripcion, unidad, cantidad, valor_unitario, valor_total FROM ccp_registro_contrato_det WHERE codigo = ? ORDER BY id',
            [$number],
            $number !== '',
        ));
    }

    /**
     * The operating budget lines of the CDP request with the names of each
     * level of their account; records the names of their accounts and
     * sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>
     */
    private function operatingLines(ContractRegistrationPrintRequest $print, int $requestId, array &$names): array
    {
        $rows = $this->rows("SELECT cuenta, cpc, fuente, valor FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = ? AND indicador = ''", [$requestId]);
        if ($rows === []) {
            $rows = $this->rows(
                "SELECT cuenta, productoservicio AS cpc, fuente, valor
                   FROM ccpetcdp_detalle
                  WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = ? AND (indicador_producto = '' OR indicador_producto IS NULL)",
                [$print->cdpNumber, $print->fiscalYear(), self::CREATION],
                $print->cdpNumber !== '',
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
     * The investment budget lines of the CDP request with the names of
     * their programmatic chain; records the names of their projects, goals
     * and sources in $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>
     */
    private function investmentLines(ContractRegistrationPrintRequest $print, int $requestId, array &$names): array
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
                [$print->cdpNumber, $print->fiscalYear(), self::CREATION],
                $print->cdpNumber !== '',
            );
        }

        $fiscalYear = $print->fiscalYear();
        $lines = [];
        foreach ($rows as $row) {
            $indicator = (string) ($row['codIndicador'] ?? '');
            $bpin = (string) ($row['bpin'] ?? '');
            $sector = substr($indicator, 0, 2);
            $programCode = substr($indicator, 0, 4);
            $program = $this->first('SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [$programCode]);
            $productCode = substr($indicator, 0, 7);
            $projectName = (string) $this->value('SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = ? AND vigencia = ?', [$bpin, $fiscalYear]);
            $sourceName = (string) $this->value('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [(string) $row['codFuente']]);
            $goalName = ! empty($row['meta']) ? $this->goalName($fiscalYear, $bpin, $indicator, (string) $row['meta']) : '';

            $names[$bpin] = $projectName;
            $names[(string) $row['meta']] = $goalName;
            $names[(string) $row['codFuente']] = $sourceName;

            $lines[] = [
                'sector' => $sector.' - '.$this->value('SELECT nombre FROM ccpetsectores WHERE codigo = ?', [$sector]),
                'program' => $programCode.' - '.($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => $productCode.' - '.$this->value('SELECT DISTINCT producto FROM ccpetproductos WHERE cod_producto LIKE ?', [$productCode]),
                'indicator' => $indicator.' - '.$this->value('SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador LIKE ?', [$indicator]),
                'bpin' => $bpin.' - '.$projectName,
                'goal' => $row['meta'].' - '.$goalName,
                'source' => $row['codFuente'].' - '.$sourceName,
                'account' => (string) $row['cuenta'],
                'value' => (float) ($row['valor'] ?? 0),
            ];
        }

        return $lines;
    }

    /**
     * The CDP's budget items, coded and described as the entity's item
     * format (`configbasica.formato_rubro`) asks, with the lines of the same
     * item added up.
     *
     * @param  array<string, string>  $names
     * @return list<array{code: string, description: string, value: float}>
     */
    private function items(ContractRegistrationPrintRequest $print, array $names): array
    {
        $rows = $this->rows(
            'SELECT cuenta, fuente, indicador_producto, bpim, meta, valor
               FROM ccpetcdp_detalle
              WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = ?',
            [$print->cdpNumber, $print->fiscalYear(), self::CREATION],
            $print->cdpNumber !== '',
        );

        $format = $this->value("SELECT formato_rubro FROM configbasica WHERE estado = 'S'") ?? '';
        $items = [];
        foreach ($rows as $row) {
            $source = (string) $row['fuente'];
            $indicator = (string) ($row['indicador_producto'] ?? '');
            $bpin = (string) $row['bpim'];
            if ($indicator === '') {
                $code = $row['cuenta'].'-'.$source;
                $description = ($names[(string) $row['cuenta']] ?? '')." - {$source} ".($names[$source] ?? '');
            } elseif ($format == 2) {
                $code = "{$indicator}-{$bpin}-{$source}";
                $description = $names[$bpin] ?? '';
            } else {
                $subprogram = (string) $this->value('SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [substr($indicator, 0, 4)]);
                $program = substr($indicator, 0, 2).'.'.substr($indicator, 2, 2).".{$subprogram}.".substr($indicator, 4, 3).'.'.substr($indicator, 7, 2);
                $description = 'Proyecto: '.($names[$bpin] ?? '').' - Meta: '.($names[(string) $row['meta']] ?? '')." - {$source} ".($names[$source] ?? '');
                $code = $row['meta'] == ''
                    ? "{$program}-{$bpin}-{$source}"
                    : "{$program}-{$bpin}-{$row['meta']}-{$source}";
            }

            $items[$code] ??= ['code' => (string) $code, 'description' => $description, 'value' => 0.0];
            $items[$code]['value'] += (float) $row['valor'];
        }

        return array_values($items);
    }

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

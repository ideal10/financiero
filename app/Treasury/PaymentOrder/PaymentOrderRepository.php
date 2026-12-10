<?php

declare(strict_types=1);

namespace App\Treasury\PaymentOrder;

use App\Budget\Signatory;
use App\Query;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Reads what the payment order (obligación) PDF prints besides the
 * screen's fields: the procurement data of the RP's CDP request, the
 * budget breakdown and items, the accounting entries and the signers.
 * Every query is a prepared statement; a query that fails reads as no
 * rows, as the legacy screen's did.
 */
final class PaymentOrderRepository
{
    /** The `comprobante_det.tipo_comp` of payment orders. */
    private const string VOUCHER_TYPE = '11';

    /** The `pptofirmas.id_comprobante` of payment orders. */
    private const string SIGNATURE_DOCUMENT = '8';

    private const string BENEFICIARY_POSITION = '0';

    /** The withholdings account every payment order's entries may carry. */
    private const string WITHHOLDINGS_ACCOUNT = '1906040001';

    private const array CONTRACT_TYPES = [
        '1' => 'OBRA',
        '2' => 'CONSULTORA DE SERVICIO',
        '3' => 'SUMINISTRO Y/O COMPRAVENTA',
        '4' => 'PRESTACIÓN DE SERVICIOS',
    ];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The procurement data of the CDP request behind the budget
     * registration: RP → CDP → CDP request.
     *
     * @return array{procurementPlan: string, procurementMethod: string, budgetType: int, expenseType: string, sectorCode: string, sectorName: string, isContract: bool, contractType: string, actNumber: string, actDate: string}
     */
    public function procurement(string $budgetRegistration, string $fiscalYear): array
    {
        $cdp = $this->firstValue('SELECT idcdp FROM ccpetrp WHERE consvigencia = ? AND vigencia = ?', [$budgetRegistration, $fiscalYear]);
        $requestId = $this->firstValue('SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = ? AND vigencia = ?', [(string) ($cdp ?? ''), $fiscalYear]);

        $request = $requestId === null || $requestId === '' ? [] : $this->first(
            'SELECT id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto
               FROM plan_solicitud_cdp WHERE id = ?',
            [(string) $requestId],
        );

        $planId = (string) ($request['id_paa'] ?? '');
        $plan = $planId === '' ? [] : $this->first(
            "SELECT p.codplan, m.nombre
               FROM contraplancompras AS p
              INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo
              WHERE p.id = ? AND p.estado = 'S'",
            [$planId],
        );

        $budgetType = (int) ($request['tipo_presupuesto'] ?? 0);
        $expenseType = $sectorCode = $sectorName = '';
        if ($budgetType === PaymentOrder::OPERATING) {
            $version = $this->latestBudgetVersion();
            $expenseType = $version === null ? '' : (string) $this->firstValue(
                'SELECT nombre FROM cuentasccpet WHERE codigo = ? AND nivel = 3 AND version = ?',
                [(string) ($request['tipo_gasto'] ?? ''), $version],
            );
        } elseif ($budgetType === PaymentOrder::INVESTMENT) {
            $sectorCode = (string) ($request['sector'] ?? '');
            $sectorName = (string) $this->firstValue('SELECT nombre FROM ccpetsectores WHERE codigo = ?', [$sectorCode]);
        }

        $isContract = (int) ($request['tipo_contrato_o_acto'] ?? 0) === 1;
        $actDate = (string) ($request['fecha_acto'] ?? '');
        if (! $isContract && $actDate !== '') {
            $parts = explode('-', $actDate);
            $actDate = ($parts[2] ?? '').'/'.($parts[1] ?? '').'/'.$parts[0];
        }

        return [
            'procurementPlan' => (string) ($plan['codplan'] ?? ''),
            'procurementMethod' => strtoupper((string) ($plan['nombre'] ?? '')),
            'budgetType' => $budgetType,
            'expenseType' => strtoupper($expenseType),
            'sectorCode' => $sectorCode,
            'sectorName' => strtoupper($sectorName),
            'isContract' => $isContract,
            'contractType' => $isContract ? (self::CONTRACT_TYPES[(string) ($request['tipo_contrato'] ?? '')] ?? 'OTRO') : '',
            'actNumber' => $isContract ? '' : (string) ($request['numero_acto'] ?? ''),
            'actDate' => $isContract ? '' : $actDate,
        ];
    }

    /**
     * The payment order's operating and investment breakdown lines and the
     * budget items they add up to, coded and described as the entity's
     * item format (`configbasica.formato_rubro`) asks. The second format
     * codes investment items with the section, validity and payment
     * method the screen shows for each line, in the lines' order.
     *
     * @param  list<array{section: string, validity: string, paymentMethod: string}>  $lineSegments
     * @return array{operatingLines: list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>, investmentLines: list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>, items: list<array{code: string, description: string, value: float}>}
     */
    public function budget(string $number, string $fiscalYear, array $lineSegments = []): array
    {
        if ($number === '') {
            return ['operatingLines' => [], 'investmentLines' => [], 'items' => []];
        }

        $names = [];
        $operatingLines = $this->operatingLines($number, $names);
        $investmentLines = $this->investmentLines($number, $fiscalYear, $names);

        return [
            'operatingLines' => $operatingLines,
            'investmentLines' => $investmentLines,
            'items' => $this->items($number, $names, $lineSegments),
        ];
    }

    /**
     * The payment order's accounting entries for its own debit and credit
     * accounts and the withholdings account, one per account and detail.
     *
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    public function accountingEntries(string $number): array
    {
        if ($number === '') {
            return [];
        }

        $rows = $this->rows(
            'SELECT cuenta, detalle, SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito
               FROM comprobante_det
              WHERE tipo_comp = ? AND numerotipo = ?
                AND cuenta IN (
                    SELECT cuenta_deb FROM tesoordenpago_cuenta WHERE id_orden = ?
                    UNION SELECT cuenta_cred FROM tesoordenpago_cuenta WHERE id_orden = ?
                    UNION SELECT ?
                )
              GROUP BY cuenta, detalle
              ORDER BY id_det ASC',
            [self::VOUCHER_TYPE, $number, $number, $number, self::WITHHOLDINGS_ACCOUNT],
        );

        return array_map(function (array $row): array {
            $name = (string) $this->firstValue('SELECT nombre FROM cuentasnicsp WHERE cuenta = ?', [(string) $row['cuenta']]);

            return [
                'account' => (string) $row['cuenta'],
                'name' => $name !== '' ? $name : 'Cuenta no creada',
                'detail' => (string) $row['detalle'],
                ...PaymentOrder::entrySide((float) $row['valdebito'], (float) $row['valcredito']),
            ];
        }, $rows);
    }

    /**
     * The full name of the user with this login, or '' when there is none.
     */
    public function userName(string $login): string
    {
        return (string) $this->firstValue('SELECT nom_usu FROM usuarios WHERE usu_usu = ?', [$login]);
    }

    /**
     * The payment order's signers in the fiscal year: position 0 is the
     * beneficiary and any other the employee holding it; a mayor's card
     * carries $mayorSignature.
     *
     * @return list<Signatory>
     */
    public function signatories(string $fiscalYear, string $beneficiaryDocument, ?string $mayorSignature = null): array
    {
        $positions = $this->rows('SELECT id_cargo FROM pptofirmas WHERE id_comprobante = ? AND vigencia = ?', [self::SIGNATURE_DOCUMENT, $fiscalYear]);

        $signatories = [];
        foreach ($positions as $position) {
            $positionId = (string) $position['id_cargo'];

            if ($positionId === self::BENEFICIARY_POSITION) {
                $signatories[] = new Signatory($this->thirdPartyName($beneficiaryDocument), 'Beneficiario');

                continue;
            }

            $holder = $this->first(
                "SELECT cedulanit, (SELECT nombrecargo FROM planaccargos WHERE codcargo = ?) AS cargo
                   FROM planestructura_terceros WHERE codcargo = ? AND estado = 'S'",
                [$positionId, $positionId],
            );
            $title = (string) ($holder['cargo'] ?? '');

            $signatories[] = new Signatory(
                $this->employeeName((string) ($holder['cedulanit'] ?? '')),
                $title,
                str_contains(strtolower($title), 'alcalde') ? $mayorSignature : null,
            );
        }

        return $signatories;
    }

    /**
     * The lines without a BPIN, each with the names of its budget levels,
     * account and source; their account and source names go into $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{budgetType: string, expenseType: string, expenseDivision: string, expenseSubdivision: string, account: string, cpc: string, source: string, value: float}>
     */
    private function operatingLines(string $number, array &$names): array
    {
        $rows = $this->rows("SELECT cuentap, productoservicio, fuente, valor FROM tesoordenpago_det WHERE id_orden = ? AND bpim = ''", [$number]);
        if ($rows === []) {
            return [];
        }

        $version = $this->latestBudgetVersion();
        $lines = [];
        foreach ($rows as $row) {
            $account = (string) $row['cuentap'];
            $source = (string) $row['fuente'];
            $accountName = $this->budgetAccountName($account, $version);
            $sourceName = $this->sourceName($source);

            $names[$account] = $accountName;
            $names[$source] = $sourceName;

            $level = fn (int $length): string => substr($account, 0, $length).' - '.$this->budgetAccountName(substr($account, 0, $length), $version);

            $lines[] = [
                'budgetType' => $level(3),
                'expenseType' => $level(5),
                'expenseDivision' => $level(8),
                'expenseSubdivision' => $level(11),
                'account' => "{$account} - {$accountName}",
                'cpc' => (string) $row['productoservicio'],
                'source' => "{$source} - {$sourceName}",
                'value' => (float) $row['valor'],
            ];
        }

        return $lines;
    }

    /**
     * The lines with a BPIN, each with the names of its sector, program,
     * product, indicator, project, goal and source; their project, goal
     * and source names go into $names.
     *
     * @param  array<string, string>  $names
     * @return list<array{sector: string, program: string, subprogram: string, product: string, indicator: string, bpin: string, goal: string, source: string, account: string, value: float}>
     */
    private function investmentLines(string $number, string $fiscalYear, array &$names): array
    {
        $rows = $this->rows(
            "SELECT indicador_producto, bpim, fuente, cuentap, valor, meta FROM tesoordenpago_det WHERE id_orden = ? AND bpim != ''",
            [$number],
        );

        $lines = [];
        foreach ($rows as $row) {
            $indicator = (string) $row['indicador_producto'];
            $bpin = (string) $row['bpim'];
            $source = (string) $row['fuente'];
            $goal = (string) $row['meta'];

            $sectorCode = substr($indicator, 0, 2);
            $programCode = substr($indicator, 0, 4);
            $productCode = substr($indicator, 0, 7);
            $program = $this->first('SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [$programCode]);
            $projectName = (string) $this->firstValue('SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = ? AND vigencia = ?', [$bpin, $fiscalYear]);
            $sourceName = $this->sourceName($source);
            $goalName = $goal === '' ? '' : $this->goalName($fiscalYear, $bpin, $indicator, $goal);

            $names[$bpin] = $projectName;
            $names[$goal] = $goalName;
            $names[$source] = $sourceName;

            $lines[] = [
                'sector' => "{$sectorCode} - ".$this->firstValue('SELECT nombre FROM ccpetsectores WHERE codigo = ?', [$sectorCode]),
                'program' => "{$programCode} - ".($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => "{$productCode} - ".$this->firstValue('SELECT DISTINCT producto FROM ccpetproductos WHERE cod_producto LIKE ?', [$productCode]),
                'indicator' => "{$indicator} - ".$this->firstValue('SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador LIKE ?', [$indicator]),
                'bpin' => "{$bpin} - {$projectName}",
                'goal' => "{$goal} - {$goalName}",
                'source' => "{$source} - {$sourceName}",
                'account' => (string) $row['cuentap'],
                'value' => (float) $row['valor'],
            ];
        }

        return $lines;
    }

    /**
     * Every line of the payment order as a budget item, the lines that
     * share an item code added up.
     *
     * @param  array<string, string>  $names
     * @param  list<array{section: string, validity: string, paymentMethod: string}>  $lineSegments
     * @return list<array{code: string, description: string, value: float}>
     */
    private function items(string $number, array $names, array $lineSegments): array
    {
        $rows = $this->rows('SELECT cuentap, fuente, indicador_producto, bpim, meta, valor FROM tesoordenpago_det WHERE id_orden = ?', [$number]);
        $format = (string) $this->firstValue("SELECT formato_rubro FROM configbasica WHERE estado = 'S'");

        $items = [];
        foreach ($rows as $index => $row) {
            $account = (string) $row['cuentap'];
            $source = (string) $row['fuente'];
            $indicator = (string) $row['indicador_producto'];
            $bpin = (string) $row['bpim'];
            $goal = (string) $row['meta'];

            if ($indicator === '') {
                $code = "{$account}-{$source}";
                $description = ($names[$account] ?? '')." - {$source} ".($names[$source] ?? '');
            } elseif ((int) $format === 2) {
                $segments = $lineSegments[$index] ?? ['section' => '', 'validity' => '', 'paymentMethod' => ''];
                $code = "{$indicator}-{$bpin}-{$source}-".substr($segments['section'], 0, 2).'-'.substr($segments['validity'], 0, 1).'-'.$segments['paymentMethod'];
                $description = $names[$bpin] ?? '';
            } else {
                $subprogram = (string) $this->firstValue('SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [substr($indicator, 0, 4)]);
                $program = substr($indicator, 0, 2).'.'.substr($indicator, 2, 2).'.'.$subprogram.'.'.substr($indicator, 4, 3).'.'.substr($indicator, 7, 2);
                $code = $goal === '' ? "{$program}-{$bpin}-{$source}" : "{$program}-{$bpin}-{$goal}-{$source}";
                $description = 'Proyecto: '.($names[$bpin] ?? '').' - Meta: '.($names[$goal] ?? '')." - {$source} ".($names[$source] ?? '');
            }

            $items[$code] ??= ['code' => $code, 'description' => $description, 'value' => 0.0];
            $items[$code]['value'] += (float) $row['valor'];
        }

        return array_values($items);
    }

    /**
     * The name of a budget account in the chart's version, followed by its
     * auxiliary's name when the code carries one after a dash; the names
     * are '' without a version (the legacy queries failed then).
     */
    private function budgetAccountName(string $account, ?string $version): string
    {
        $parts = explode('-', $account);
        $name = $version === null ? '' : (string) $this->firstValue('SELECT nombre FROM cuentasccpet WHERE codigo = ? AND version = ?', [$parts[0], $version]);

        if (($parts[1] ?? '') !== '') {
            $auxiliary = $version === null ? '' : (string) $this->firstValue(
                'SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = ? AND codigo_auxiliar = ? AND version = ?',
                [$parts[0], $parts[1], $version],
            );

            return "{$name} - {$auxiliary}";
        }

        return $name;
    }

    private function sourceName(string $source): string
    {
        return (string) $this->firstValue('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [$source]);
    }

    /**
     * The name of a project's goal in the development plan, '' when the
     * fiscal year is missing (the legacy query failed then).
     */
    private function goalName(string $fiscalYear, string $bpin, string $indicator, string $goal): string
    {
        if ($fiscalYear === '') {
            return '';
        }

        return (string) $this->firstValue(
            'SELECT det.nombre
               FROM plan_inscripcion_proyectos cab
              INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
              INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
              INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
              WHERE cab.vigencia = ? AND pro.bpin = ? AND det.indicador = ? AND det.codigo = ?',
            [$fiscalYear, $bpin, $indicator, $goal],
        );
    }

    private function latestBudgetVersion(): ?string
    {
        $version = $this->firstValue('SELECT MAX(version) FROM cuentasccpet');

        return $version === null ? null : (string) $version;
    }

    /**
     * A third party's name parts that are not empty, joined by spaces (as
     * the legacy buscatercero()).
     */
    private function thirdPartyName(string $document): string
    {
        $row = $this->first('SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = ?', [$document]);

        return implode(' ', array_filter([
            $row['nombre1'] ?? null,
            $row['nombre2'] ?? null,
            $row['apellido1'] ?? null,
            $row['apellido2'] ?? null,
            $row['razonsocial'] ?? null,
        ]));
    }

    /**
     * The name of the active employee whose document contains $document,
     * the last in surname order (as the legacy buscar_empleado()).
     */
    private function employeeName(string $document): string
    {
        $rows = $this->rows(
            "SELECT CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2) AS nombre
               FROM terceros t, planestructura_terceros pt, planaccargos pl
              WHERE pt.estado = 'S' AND pt.cedulanit = t.cedulanit AND pl.codcargo = pt.codcargo
                AND t.cedulanit LIKE CONCAT('%', ?, '%')
              ORDER BY t.apellido1, t.apellido2, t.nombre1, t.nombre2",
            [$document],
        );

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nombre'];
    }

    /**
     * @param  list<scalar|null>  $parameters
     */
    private function firstValue(string $sql, array $parameters = []): mixed
    {
        $row = $this->first($sql, $parameters);

        return $row === [] ? null : reset($row);
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>
     */
    private function first(string $sql, array $parameters = []): array
    {
        return $this->rows($sql, $parameters)[0] ?? [];
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $parameters = []): array
    {
        try {
            return Query::select($this->connection, $sql, $parameters);
        } catch (RuntimeException|mysqli_sql_exception) {
            return [];
        }
    }
}

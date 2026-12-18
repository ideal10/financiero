<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OrdenPago;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Reads what the payment order (obligación) PDF prints besides the
 * screen's fields: the procurement data of the RP's CDP request, the
 * budget breakdown and items, the accounting entries and the signers.
 * Every query is a prepared statement; a query that fails reads as no
 * rows, as the legacy screen's did.
 */
final class OrdenPagoRepository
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

    public function __construct(private readonly Connection $db)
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
        $cdp = $this->firstValue($this->db->table('ccpetrp')->select('idcdp')->where('consvigencia', $budgetRegistration)->where('vigencia', $fiscalYear));
        $requestId = $this->firstValue($this->db->table('ccpet_solicitud_cdp')->select('id_solicitud_cdp')->where('consecutivo', (string) ($cdp ?? ''))->where('vigencia', $fiscalYear));

        $request = $requestId === null || $requestId === '' ? [] : $this->first(
            $this->db->table('plan_solicitud_cdp')
                ->select('id_paa', 'tipo_presupuesto', 'tipo_gasto', 'sector', 'tipo_contrato_o_acto', 'tipo_contrato', 'numero_acto', 'fecha_acto')
                ->where('id', (string) $requestId),
        );

        $planId = (string) ($request['id_paa'] ?? '');
        $plan = $planId === '' ? [] : $this->first(
            $this->db->table('contraplancompras as p')
                ->select('p.codplan', 'm.nombre')
                ->join('plan_modalidad_seleccion as m', 'p.modalidad', '=', 'm.codigo')
                ->where('p.id', $planId)
                ->where('p.estado', 'S'),
        );

        $budgetType = (int) ($request['tipo_presupuesto'] ?? 0);
        $expenseType = $sectorCode = $sectorName = '';
        if ($budgetType === OrdenPago::OPERATING) {
            $version = $this->latestBudgetVersion();
            $expenseType = $version === null ? '' : (string) $this->firstValue(
                $this->db->table('cuentasccpet')->select('nombre')->where('codigo', (string) ($request['tipo_gasto'] ?? ''))->whereRaw('nivel = 3')->where('version', $version),
            );
        } elseif ($budgetType === OrdenPago::INVESTMENT) {
            $sectorCode = (string) ($request['sector'] ?? '');
            $sectorName = (string) $this->firstValue($this->db->table('ccpetsectores')->select('nombre')->where('codigo', $sectorCode));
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
            $this->db->table('comprobante_det')
                ->select('cuenta', 'detalle')
                ->selectRaw('SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito')
                ->where('tipo_comp', self::VOUCHER_TYPE)
                ->where('numerotipo', $number)
                ->whereIn('cuenta', fn (Builder $accounts): Builder => $accounts->from('tesoordenpago_cuenta')
                    ->select('cuenta_deb')
                    ->where('id_orden', $number)
                    ->union($this->db->table('tesoordenpago_cuenta')->select('cuenta_cred')->where('id_orden', $number))
                    ->union($this->db->query()->selectRaw('?', [self::WITHHOLDINGS_ACCOUNT])))
                ->groupBy('cuenta', 'detalle')
                ->orderBy('id_det'),
        );

        return array_map(function (array $row): array {
            $name = (string) $this->firstValue($this->db->table('cuentasnicsp')->select('nombre')->where('cuenta', (string) $row['cuenta']));

            return [
                'account' => (string) $row['cuenta'],
                'name' => $name !== '' ? $name : 'Cuenta no creada',
                'detail' => (string) $row['detalle'],
                ...OrdenPago::entrySide((float) $row['valdebito'], (float) $row['valcredito']),
            ];
        }, $rows);
    }

    /**
     * The full name of the user with this login, or '' when there is none.
     */
    public function userName(string $login): string
    {
        return (string) $this->firstValue($this->db->table('usuarios')->select('nom_usu')->where('usu_usu', $login));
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
        $positions = $this->rows($this->db->table('pptofirmas')->select('id_cargo')->where('id_comprobante', self::SIGNATURE_DOCUMENT)->where('vigencia', $fiscalYear));

        $signatories = [];
        foreach ($positions as $position) {
            $positionId = (string) $position['id_cargo'];

            if ($positionId === self::BENEFICIARY_POSITION) {
                $signatories[] = new Signatory($this->thirdPartyName($beneficiaryDocument), 'Beneficiario');

                continue;
            }

            $holder = $this->first(
                $this->db->table('planestructura_terceros')
                    ->select('cedulanit')
                    ->selectSub(fn (Builder $title): Builder => $title->from('planaccargos')->select('nombrecargo')->where('codcargo', $positionId), 'cargo')
                    ->where('codcargo', $positionId)
                    ->where('estado', 'S'),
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
        $rows = $this->rows($this->db->table('tesoordenpago_det')->select('cuentap', 'productoservicio', 'fuente', 'valor')->where('id_orden', $number)->where('bpim', ''));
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
            $this->db->table('tesoordenpago_det')
                ->select('indicador_producto', 'bpim', 'fuente', 'cuentap', 'valor', 'meta')
                ->where('id_orden', $number)
                ->where('bpim', '!=', ''),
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
            $program = $this->first($this->db->table('ccpetprogramas')->select('nombre', 'codigo_subprograma', 'nombre_subprograma')->where('codigo', 'like', $programCode));
            $projectName = (string) $this->firstValue($this->db->table('ccpproyectospresupuesto')->select('nombre')->where('codigo', $bpin)->where('vigencia', $fiscalYear));
            $sourceName = $this->sourceName($source);
            $goalName = $goal === '' ? '' : $this->goalName($fiscalYear, $bpin, $indicator, $goal);

            $names[$bpin] = $projectName;
            $names[$goal] = $goalName;
            $names[$source] = $sourceName;

            $lines[] = [
                'sector' => "{$sectorCode} - ".$this->firstValue($this->db->table('ccpetsectores')->select('nombre')->where('codigo', $sectorCode)),
                'program' => "{$programCode} - ".($program['nombre'] ?? ''),
                'subprogram' => $programCode.($program['codigo_subprograma'] ?? '').' - '.($program['nombre_subprograma'] ?? ''),
                'product' => "{$productCode} - ".$this->firstValue($this->db->table('ccpetproductos')->distinct()->select('producto')->where('cod_producto', 'like', $productCode)),
                'indicator' => "{$indicator} - ".$this->firstValue($this->db->table('ccpetproductos')->select('indicador_producto')->where('codigo_indicador', 'like', $indicator)),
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
        $rows = $this->rows($this->db->table('tesoordenpago_det')->select('cuentap', 'fuente', 'indicador_producto', 'bpim', 'meta', 'valor')->where('id_orden', $number));
        $format = (string) $this->firstValue($this->db->table('configbasica')->select('formato_rubro')->where('estado', 'S'));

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
                $subprogram = (string) $this->firstValue($this->db->table('ccpetprogramas')->select('codigo_subprograma')->where('codigo', 'like', substr($indicator, 0, 4)));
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
        $name = $version === null ? '' : (string) $this->firstValue($this->db->table('cuentasccpet')->select('nombre')->where('codigo', $parts[0])->where('version', $version));

        if (($parts[1] ?? '') !== '') {
            $auxiliary = $version === null ? '' : (string) $this->firstValue(
                $this->db->table('cuentasccpet')->select('nombre_auxiliar')->where('codigo', $parts[0])->where('codigo_auxiliar', $parts[1])->where('version', $version),
            );

            return "{$name} - {$auxiliary}";
        }

        return $name;
    }

    private function sourceName(string $source): string
    {
        return (string) $this->firstValue($this->db->table('ccpet_fuentes_cuipo')->select('nombre')->where('codigo_fuente', $source));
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
            $this->db->table('plan_inscripcion_proyectos as cab')
                ->select('det.nombre')
                ->join('plan_banco_proyectos as pro', 'pro.id', '=', 'cab.banco_proyecto_id')
                ->join('plan_indicativo_cab as ind', 'ind.pdt_id', '=', 'pro.pdt_id')
                ->join('plan_indicativo_det_metas as det', 'ind.id', '=', 'det.plan_id')
                ->where('cab.vigencia', $fiscalYear)
                ->where('pro.bpin', $bpin)
                ->where('det.indicador', $indicator)
                ->where('det.codigo', $goal),
        );
    }

    private function latestBudgetVersion(): ?string
    {
        $version = $this->firstValue($this->db->table('cuentasccpet')->selectRaw('MAX(version)'));

        return $version === null ? null : (string) $version;
    }

    /**
     * A third party's name parts that are not empty, joined by spaces (as
     * the legacy buscatercero()).
     */
    private function thirdPartyName(string $document): string
    {
        $row = $this->first($this->db->table('terceros')->select('nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial')->where('cedulanit', $document));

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
            $this->db->table('terceros as t')
                ->selectRaw("CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2) AS nombre")
                ->join('planestructura_terceros as pt', 'pt.cedulanit', '=', 't.cedulanit')
                ->join('planaccargos as pl', 'pl.codcargo', '=', 'pt.codcargo')
                ->where('pt.estado', 'S')
                ->whereRaw("t.cedulanit LIKE CONCAT('%', ?, '%')", [$document])
                ->orderBy('t.apellido1')
                ->orderBy('t.apellido2')
                ->orderBy('t.nombre1')
                ->orderBy('t.nombre2'),
        );

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nombre'];
    }

    private function firstValue(Builder $query): mixed
    {
        $row = $this->first($query);

        return $row === [] ? null : reset($row);
    }

    /**
     * @return array<string, mixed>
     */
    private function first(Builder $query): array
    {
        return $this->rows($query)[0] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        try {
            return $query->get()->map(fn (object $row): array => (array) $row)->all();
        } catch (QueryException) {
            return [];
        }
    }
}

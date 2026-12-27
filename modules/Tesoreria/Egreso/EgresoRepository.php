<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Tercero\TerceroRecord;
use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * Reads what the disbursement (egreso) PDF prints besides the screen's
 * fields: the procurement data of the payment order's CDP request, the
 * budget items paid, the accounting entries, the third-party accounts and
 * the signers. A query that fails reads as no rows, as the legacy screen's
 * did.
 */
final class EgresoRepository
{
    /** The `comprobante_det.tipo_comp` of disbursements. */
    private const string VOUCHER_TYPE = '6';

    /** The `pptofirmas.id_comprobante` of disbursements. */
    private const string SIGNATURE_DOCUMENT = '11';

    private const string BENEFICIARY_POSITION = '0';

    private const string PROFESSIONAL_POSITION = '40';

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
     * The procurement data of the CDP request behind the payment order:
     * payment order → RP → CDP → CDP request.
     *
     * @return array{procurementPlan: string, procurementMethod: string, budgetType: int, expenseType: string, sectorCode: string, sectorName: string, isContract: bool, contractType: string, actNumber: string, actDate: string}
     */
    public function procurement(string $paymentOrder, string $fiscalYear): array
    {
        $rp = $this->firstValue($this->db->table('tesoordenpago')->select('id_rp')->where('id_orden', $paymentOrder));
        $cdp = $this->firstValue($this->db->table('ccpetrp')->select('idcdp')->where('consvigencia', $rp ?? '')->where('vigencia', $fiscalYear));
        $requestId = $this->firstValue($this->db->table('ccpet_solicitud_cdp')->select('id_solicitud_cdp')->where('consecutivo', $cdp ?? '')->where('vigencia', $fiscalYear));

        $request = $requestId === null ? [] : $this->first(
            $this->db->table('plan_solicitud_cdp')
                ->select('id_paa', 'tipo_presupuesto', 'tipo_gasto', 'sector', 'tipo_contrato_o_acto', 'tipo_contrato', 'numero_acto', 'fecha_acto')
                ->where('id', $requestId),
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
        if ($budgetType === Egreso::OPERATING) {
            $version = $this->latestBudgetVersion();
            $expenseType = $version === null ? '' : (string) $this->firstValue(
                $this->db->table('cuentasccpet')->select('nombre')->where('codigo', (string) ($request['tipo_gasto'] ?? ''))->whereRaw('nivel = 3')->where('version', $version),
            );
        } elseif ($budgetType === Egreso::INVESTMENT) {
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
            'procurementMethod' => mb_strtoupper((string) ($plan['nombre'] ?? '')),
            'budgetType' => $budgetType,
            'expenseType' => mb_strtoupper($expenseType),
            'sectorCode' => $sectorCode,
            'sectorName' => mb_strtoupper($sectorName),
            'isContract' => $isContract,
            'contractType' => $isContract ? (self::CONTRACT_TYPES[(string) ($request['tipo_contrato'] ?? '')] ?? 'OTRO') : '',
            'actNumber' => $isContract ? '' : (string) ($request['numero_acto'] ?? ''),
            'actDate' => $isContract ? '' : $actDate,
        ];
    }

    /**
     * The budget items the payment order pays, coded and described as the
     * entity's item format (`configbasica.formato_rubro`) asks.
     *
     * @param  int|null  $payment  el egreso: solo los rubros que paga y cuánto; null, los de toda la obligación
     * @return list<array{code: string, description: string, value: float}>
     */
    public function items(string $paymentOrder, string $fiscalYear, ?int $payment = null): array
    {
        if ($paymentOrder === '') {
            return [];
        }

        $lines = $this->rows(
            $this->db->table('tesoordenpago_det')
                ->select('cuentap', 'fuente', 'indicador_producto', 'bpim', 'meta', 'valor', 'seccion_presupuestal', 'codigo_vigenciag', 'medio_pago')
                ->where('id_orden', $paymentOrder)
                ->when($payment !== null, static fn (Builder $q): Builder => $q->addSelect('id_det')->orderBy('id_det')),
        );
        $paid = $payment === null ? [] : $this->db->table('tesoegresos_det')->where('id_egreso', $payment)->pluck('valor_bruto', 'id_orden_det')->all();
        if ($paid !== []) {
            $lines = array_values(array_filter(
                array_map(static fn (array $line): array => ['valor' => $paid[(int) $line['id_det']] ?? 0] + $line, $lines),
                static fn (array $line): bool => (float) $line['valor'] > 0,
            ));
        }
        $version = $this->latestBudgetVersion();
        $names = $this->itemNames($lines, $fiscalYear, $version);
        $format = (string) $this->firstValue($this->db->table('configbasica')->select('formato_rubro')->where('estado', 'S'));

        $items = [];
        foreach ($lines as $line) {
            $account = (string) $line['cuentap'];
            $source = (string) $line['fuente'];
            $indicator = (string) $line['indicador_producto'];
            $bpin = (string) $line['bpim'];
            $goal = (string) $line['meta'];

            if ($indicator === '') {
                $code = "{$account}-{$source}";
                $description = ($names[$account] ?? '')." - {$source} ".($names[$source] ?? '');
            } elseif ((int) $format === 2) {
                $code = "{$indicator}-{$bpin}-{$source}-{$line['seccion_presupuestal']}-{$line['codigo_vigenciag']}-{$line['medio_pago']}";
                $description = $names[$bpin] ?? '';
            } else {
                $subprogram = (string) $this->firstValue($this->db->table('ccpetprogramas')->select('codigo_subprograma')->where('codigo', 'like', substr($indicator, 0, 4)));
                $program = substr($indicator, 0, 2).'.'.substr($indicator, 2, 2).'.'.$subprogram.'.'.substr($indicator, 4, 3).'.'.substr($indicator, 7, 2);
                $code = $goal === '' ? "{$program}-{$bpin}-{$source}" : "{$program}-{$bpin}-{$goal}-{$source}";
                $description = 'Proyecto: '.($names[$bpin] ?? '').' - Meta: '.($names[$goal] ?? '')." - {$source} ".($names[$source] ?? '');
            }

            $items[] = ['code' => $code, 'description' => $description, 'value' => (float) $line['valor']];
        }

        return $items;
    }

    /**
     * The disbursement's accounting entries, one per account with its
     * debits and credits netted.
     *
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    public function accountingEntries(string $number): array
    {
        $rows = $this->rows(
            $this->db->table('comprobante_det')
                ->select('cuenta', 'detalle')
                ->selectRaw('SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito')
                ->where('tipo_comp', self::VOUCHER_TYPE)
                ->where('numerotipo', $number)
                ->groupBy('cuenta')
                ->orderBy('cuenta'),
        );

        return array_map(function (array $row): array {
            $name = (string) $this->firstValue($this->db->table('cuentasnicsp')->select('nombre')->where('cuenta', (string) $row['cuenta']));

            return [
                'account' => (string) $row['cuenta'],
                'name' => $name !== '' ? $name : 'Cuenta no creada',
                'detail' => (string) $row['detalle'],
                ...Egreso::netEntry((float) $row['valdebito'], (float) $row['valcredito']),
            ];
        }, $rows);
    }

    /**
     * The third parties and bank accounts the disbursement was split into.
     *
     * @return list<array{document: string, name: string, account: string, accountName: string, value: float}>
     */
    public function thirdPartyAccounts(string $number): array
    {
        $rows = $this->rows($this->db->table('tesoegresos_multicuentas')->select('tercero', 'cuentabanco', 'banco', 'valor')->where('id_egreso', $number));

        return array_map(fn (array $row): array => [
            'document' => (string) $row['tercero'],
            'name' => $this->thirdPartyName((string) $row['tercero']),
            'account' => (string) $row['cuentabanco'],
            'accountName' => $this->auxiliaryAccountName((string) $row['banco']),
            'value' => (float) $row['valor'],
        ], $rows);
    }

    /**
     * The full name of the user with this login, or '' when there is none.
     */
    public function userName(string $login): string
    {
        return (string) $this->firstValue($this->db->table('usuarios')->select('nom_usu')->where('usu_usu', $login));
    }

    /**
     * The disbursement's signers in the fiscal year: position 0 is the
     * beneficiary, position 40 the user who made it and any other the
     * employee holding it; a mayor's card carries $mayorSignature.
     *
     * @return list<Signatory>
     */
    public function signatories(string $fiscalYear, string $beneficiaryDocument, string $madeBy, ?string $mayorSignature = null): array
    {
        $positions = $this->rows($this->db->table('pptofirmas')->select('id_cargo')->where('id_comprobante', self::SIGNATURE_DOCUMENT)->where('vigencia', $fiscalYear));

        $signatories = [];
        foreach ($positions as $position) {
            $positionId = (string) $position['id_cargo'];

            if ($positionId === self::BENEFICIARY_POSITION) {
                $signatories[] = new Signatory($this->thirdPartyName($beneficiaryDocument), 'Beneficiario');
            } elseif ($positionId === self::PROFESSIONAL_POSITION) {
                $signatories[] = new Signatory($madeBy, 'Profesional');
            } else {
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
                    str_contains(mb_strtolower($title), 'alcalde') ? $mayorSignature : null,
                );
            }
        }

        return $signatories;
    }

    /**
     * The names of the payment order lines' accounts, projects, goals and
     * sources, keyed by their codes.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array<string, string>
     */
    private function itemNames(array $lines, string $fiscalYear, ?string $version): array
    {
        $names = [];
        foreach ($lines as $line) {
            $account = (string) $line['cuentap'];
            $source = (string) $line['fuente'];
            $sourceName = (string) $this->firstValue($this->db->table('ccpet_fuentes_cuipo')->select('nombre')->where('codigo_fuente', $source));

            if (substr($account, 0, 3) === '2.3') {
                $bpin = (string) $line['bpim'];
                $goal = (string) $line['meta'];

                $names[$bpin] = (string) $this->firstValue($this->db->table('ccpproyectospresupuesto')->select('nombre')->where('codigo', $bpin)->where('vigencia', $fiscalYear));
                $names[$goal] = $goal === '' ? '' : (string) $this->firstValue(
                    $this->db->table('plan_inscripcion_proyectos as cab')
                        ->select('det.nombre')
                        ->join('plan_banco_proyectos as pro', 'pro.id', '=', 'cab.banco_proyecto_id')
                        ->join('plan_indicativo_cab as ind', 'ind.pdt_id', '=', 'pro.pdt_id')
                        ->join('plan_indicativo_det_metas as det', 'ind.id', '=', 'det.plan_id')
                        ->where('cab.vigencia', $fiscalYear)
                        ->where('pro.bpin', $bpin)
                        ->where('det.indicador', (string) $line['indicador_producto'])
                        ->where('det.codigo', $goal),
                );
            } else {
                $parts = explode('-', $account);
                $name = $version === null ? '' : (string) $this->firstValue($this->db->table('cuentasccpet')->select('nombre')->where('codigo', $parts[0])->where('version', $version));

                if (($parts[1] ?? '') !== '') {
                    $auxiliary = $version === null ? '' : (string) $this->firstValue(
                        $this->db->table('cuentasccpet')->select('nombre_auxiliar')->where('codigo', $parts[0])->where('codigo_auxiliar', $parts[1])->where('version', $version),
                    );
                    $name = "{$name} - {$auxiliary}";
                }

                $names[$account] = $name;
            }

            $names[$source] = $sourceName;
        }

        return $names;
    }

    private function latestBudgetVersion(): ?string
    {
        $version = $this->firstValue($this->db->table('cuentasccpet')->selectRaw('MAX(version)'));

        return $version === null ? null : (string) $version;
    }

    /** TerceroRecord::name(), empty for a missing third party. */
    private function thirdPartyName(string $document): string
    {
        return TerceroRecord::name($this->first($this->db->table('terceros')->select(TerceroRecord::NAME_COLUMNS)->where('cedulanit', $document)));
    }

    /**
     * The name of an auxiliary account of the chart of accounts, '' when
     * there is none (as the legacy buscacuenta()).
     */
    private function auxiliaryAccountName(string $account): string
    {
        $rows = $this->rows($this->db->table('cuentas')->select('nombre')->where('cuenta', $account)->where('tipo', 'Auxiliar'));

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nombre'];
    }

    /**
     * The name of the active employee whose document contains $document,
     * the last in surname order (as the legacy buscar_empleado()).
     */
    private function employeeName(string $document): string
    {
        $rows = $this->rows(
            $this->db->table('terceros as t')
                ->select(array_map(static fn (string $column): string => 't.'.$column, TerceroRecord::NAME_COLUMNS))
                ->join('planestructura_terceros as pt', 'pt.cedulanit', '=', 't.cedulanit')
                ->join('planaccargos as pl', 'pl.codcargo', '=', 'pt.codcargo')
                ->where('pt.estado', 'S')
                ->whereRaw("t.cedulanit LIKE CONCAT('%', ?, '%')", [$document])
                ->orderBy('t.apellido1')
                ->orderBy('t.apellido2')
                ->orderBy('t.nombre1')
                ->orderBy('t.nombre2'),
        );

        return $rows === [] ? '' : TerceroRecord::name($rows[array_key_last($rows)]);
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

<?php

declare(strict_types=1);

namespace App\Treasury\Disbursement;

use App\Budget\Signatory;
use App\Query;
use mysqli;
use mysqli_sql_exception;
use RuntimeException;

/**
 * Reads what the disbursement (egreso) PDF prints besides the screen's
 * fields: the procurement data of the payment order's CDP request, the
 * budget items paid, the accounting entries, the third-party accounts and
 * the signers. Every query is a prepared statement; a query that fails
 * reads as no rows, as the legacy screen's did.
 */
final class DisbursementRepository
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

    public function __construct(private readonly mysqli $connection)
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
        $rp = $this->firstValue('SELECT id_rp FROM tesoordenpago WHERE id_orden = ?', [$paymentOrder]);
        $cdp = $this->firstValue('SELECT idcdp FROM ccpetrp WHERE consvigencia = ? AND vigencia = ?', [$rp ?? '', $fiscalYear]);
        $requestId = $this->firstValue('SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = ? AND vigencia = ?', [$cdp ?? '', $fiscalYear]);

        $request = $requestId === null ? [] : $this->first(
            'SELECT id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto
               FROM plan_solicitud_cdp WHERE id = ?',
            [$requestId],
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
        if ($budgetType === Disbursement::OPERATING) {
            $version = $this->latestBudgetVersion();
            $expenseType = $version === null ? '' : (string) $this->firstValue(
                'SELECT nombre FROM cuentasccpet WHERE codigo = ? AND nivel = 3 AND version = ?',
                [(string) ($request['tipo_gasto'] ?? ''), $version],
            );
        } elseif ($budgetType === Disbursement::INVESTMENT) {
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
     * @return list<array{code: string, description: string, value: float}>
     */
    public function items(string $paymentOrder, string $fiscalYear): array
    {
        if ($paymentOrder === '') {
            return [];
        }

        $lines = $this->rows(
            'SELECT cuentap, fuente, indicador_producto, bpim, meta, valor, seccion_presupuestal, codigo_vigenciag, medio_pago
               FROM tesoordenpago_det WHERE id_orden = ?',
            [$paymentOrder],
        );
        $version = $this->latestBudgetVersion();
        $names = $this->itemNames($lines, $fiscalYear, $version);
        $format = (string) $this->firstValue("SELECT formato_rubro FROM configbasica WHERE estado = 'S'");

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
                $subprogram = (string) $this->firstValue('SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE ?', [substr($indicator, 0, 4)]);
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
            'SELECT cuenta, detalle, SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito
               FROM comprobante_det
              WHERE tipo_comp = ? AND numerotipo = ?
              GROUP BY cuenta
              ORDER BY cuenta ASC',
            [self::VOUCHER_TYPE, $number],
        );

        return array_map(function (array $row): array {
            $name = (string) $this->firstValue('SELECT nombre FROM cuentasnicsp WHERE cuenta = ?', [(string) $row['cuenta']]);

            return [
                'account' => (string) $row['cuenta'],
                'name' => $name !== '' ? $name : 'Cuenta no creada',
                'detail' => (string) $row['detalle'],
                ...Disbursement::netEntry((float) $row['valdebito'], (float) $row['valcredito']),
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
        $rows = $this->rows('SELECT tercero, cuentabanco, banco, valor FROM tesoegresos_multicuentas WHERE id_egreso = ?', [$number]);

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
        return (string) $this->firstValue('SELECT nom_usu FROM usuarios WHERE usu_usu = ?', [$login]);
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
        $positions = $this->rows('SELECT id_cargo FROM pptofirmas WHERE id_comprobante = ? AND vigencia = ?', [self::SIGNATURE_DOCUMENT, $fiscalYear]);

        $signatories = [];
        foreach ($positions as $position) {
            $positionId = (string) $position['id_cargo'];

            if ($positionId === self::BENEFICIARY_POSITION) {
                $signatories[] = new Signatory($this->thirdPartyName($beneficiaryDocument), 'Beneficiario');
            } elseif ($positionId === self::PROFESSIONAL_POSITION) {
                $signatories[] = new Signatory($madeBy, 'Profesional');
            } else {
                $holder = $this->first(
                    "SELECT cedulanit, (SELECT nombrecargo FROM planaccargos WHERE codcargo = ?) AS cargo
                       FROM planestructura_terceros WHERE codcargo = ? AND estado = 'S'",
                    [$positionId, $positionId],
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
            $sourceName = (string) $this->firstValue('SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?', [$source]);

            if (substr($account, 0, 3) === '2.3') {
                $bpin = (string) $line['bpim'];
                $goal = (string) $line['meta'];

                $names[$bpin] = (string) $this->firstValue('SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = ? AND vigencia = ?', [$bpin, $fiscalYear]);
                $names[$goal] = $goal === '' ? '' : (string) $this->firstValue(
                    'SELECT det.nombre
                       FROM plan_inscripcion_proyectos cab
                      INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
                      INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
                      INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
                      WHERE cab.vigencia = ? AND pro.bpin = ? AND det.indicador = ? AND det.codigo = ?',
                    [$fiscalYear, $bpin, (string) $line['indicador_producto'], $goal],
                );
            } else {
                $parts = explode('-', $account);
                $name = $version === null ? '' : (string) $this->firstValue('SELECT nombre FROM cuentasccpet WHERE codigo = ? AND version = ?', [$parts[0], $version]);

                if (($parts[1] ?? '') !== '') {
                    $auxiliary = $version === null ? '' : (string) $this->firstValue(
                        'SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = ? AND codigo_auxiliar = ? AND version = ?',
                        [$parts[0], $parts[1], $version],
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
     * The name of an auxiliary account of the chart of accounts, '' when
     * there is none (as the legacy buscacuenta()).
     */
    private function auxiliaryAccountName(string $account): string
    {
        $rows = $this->rows("SELECT nombre FROM cuentas WHERE cuenta = ? AND tipo = 'Auxiliar'", [$account]);

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['nombre'];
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

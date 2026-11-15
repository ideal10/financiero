<?php

namespace App\Treasury\PropertyTax\Accounting;

use InvalidArgumentException;
use mysqli;
use RuntimeException;

/**
 * Accounting entries for a predial cash receipt ("recibo de caja", comprobante
 * type 5): electronic payments (api/electronic-payment-voucher.php), agreement
 * payments booked from AMS (api/agreement-payment-voucher.php) and the abono
 * screen (Agreements\AbonoService).
 *
 * The concept-by-concept rules are AMS v0.1's
 * (`App\Helpers\Tesoreria\PredialTransactionContabilidad`), which are also the
 * cash desk's (teso-recibocaja.php): which accounts a concept hits comes from
 * `conceptoscontables_det`, and which income code / budget source it reports
 * under comes from `tesoingresos_predial_det`. Every amount collected ends up
 * debited on the cash account the caller passes in.
 *
 * Deliberate differences from v0.1:
 *   - amounts arrive from the caller (AMS already computed the liquidation)
 *     instead of being read from the local `tesoliquidapredial*` tables;
 *   - the entries are built first and checked for balance and coverage before
 *     anything is written, and every statement is prepared;
 *   - an income code's concepts are read at that code's own latest year, one
 *     row per concept;
 *   - the receipt fee (administrative charge) is booked on concept 35 when the
 *     tenant configures it, as the cash desk does; v0.1 left it out.
 *
 * Fiscal-year rows ("vigencias") keep the Spanish keys of the tables they
 * mirror: vigencia, predial, predial_descuento, predial_intereses, ambiental,
 * ambiental_intereses, ambiental_cobrado, bomberil, bomberil_intereses,
 * alumbrado, cargo_administrativo, total_liquidacion.
 */
final class CashReceiptAccounting
{
    public const VOUCHER_TYPE = 5;

    public const COST_CENTER = '01';

    public const MOVEMENT_TYPE = '101';

    /** Which amount of a fiscal year each income concept accounts for. */
    public const FIELD_BY_CONCEPT = [
        '20' => 'predial',
        '21' => 'predial',
        '22' => 'predial',
        '23' => 'predial',
        '24' => 'ambiental',
        '25' => 'ambiental',
        '26' => 'bomberil',
        '27' => 'bomberil',
        '28' => 'predial_intereses',
        '29' => 'ambiental_intereses',
        '30' => 'bomberil_intereses',
        '34' => 'alumbrado',
    ];

    private const DETAIL_FIELDS = ['type', 'net_value', 'incentive_discount', 'interest', 'interest_discount', 'total'];

    /**
     * Checks the assessment list AMS sends: each one needs a fiscal year and a
     * details list whose amounts are numeric.
     *
     * @param array<int, mixed> $assessments
     *
     * @throws InvalidPayloadException
     */
    public static function validateAssessments(array $assessments, string $noun = 'assessment', bool $detailsRequired = true): void
    {
        foreach ($assessments as $assessment) {
            $hasDetails = isset($assessment['fiscal_year'], $assessment['details'])
                && is_array($assessment['details'])
                && (! $detailsRequired || $assessment['details'] !== []);

            if (! $hasDetails) {
                $list = $detailsRequired ? 'a non-empty details list' : 'a details list';

                throw new InvalidPayloadException('Every ' . $noun . ' needs fiscal_year and ' . $list . '.');
            }

            foreach ($assessment['details'] as $detail) {
                foreach (self::DETAIL_FIELDS as $field) {
                    if (! array_key_exists($field, $detail) || ($field !== 'type' && ! is_numeric($detail[$field]))) {
                        throw new InvalidPayloadException("Every detail needs a valid {$field}.");
                    }
                }
            }
        }
    }

    /**
     * Collapses an AMS assessment detail list into the per-fiscal-year amounts
     * the concept rules work with. `incentive_discount` is the prompt-payment
     * discount on the predial; `*_interest` is net of any interest discount.
     * `ambiental_cobrado` tells whether AMS charged an environmental detail
     * that year, which is what v0.1's statute flag (`estatutos.ambiental`)
     * meant.
     *
     * @param array<int, array<string, mixed>> $assessments
     *
     * @return array<int, array<string, int|float|bool>>
     */
    public static function summarizeAssessments(array $assessments): array
    {
        $typeToField = [
            'property' => 'predial',
            'environmental' => 'ambiental',
            'fire_department' => 'bomberil',
            'street_lighting' => 'alumbrado',
        ];

        $vigencias = [];

        foreach ($assessments as $assessment) {
            $row = [
                'vigencia' => (int) $assessment['fiscal_year'],
                'predial' => 0.0,
                'predial_descuento' => 0.0,
                'predial_intereses' => 0.0,
                'ambiental' => 0.0,
                'ambiental_intereses' => 0.0,
                'ambiental_cobrado' => false,
                'bomberil' => 0.0,
                'bomberil_intereses' => 0.0,
                'alumbrado' => 0.0,
                'cargo_administrativo' => 0.0,
                'total_liquidacion' => 0.0,
            ];

            foreach ($assessment['details'] as $detail) {
                $field = $typeToField[$detail['type']] ?? null;

                if ($field === null) {
                    throw new InvalidArgumentException("Unknown assessment detail type [{$detail['type']}].");
                }

                $interest = (float) $detail['interest'] - (float) $detail['interest_discount'];

                $row[$field] += (float) $detail['net_value'];
                $row['total_liquidacion'] += (float) $detail['total'];

                if ($field === 'predial') {
                    $row['predial_descuento'] += (float) $detail['incentive_discount'];
                    $row['predial_intereses'] += $interest;
                } elseif ($field === 'ambiental') {
                    $row['ambiental_cobrado'] = true;
                    $row['ambiental_intereses'] += $interest;
                } elseif ($field === 'bomberil') {
                    $row['bomberil_intereses'] += $interest;
                } elseif ($interest != 0.0) {
                    // Alumbrado has no interest concept in the chart; refuse rather than drop money.
                    throw new InvalidArgumentException('Street lighting interest has no accounting concept.');
                }
            }

            $vigencias[] = $row;
        }

        return $vigencias;
    }

    /**
     * Puts the receipt fee on the latest fiscal year, inside that year's total,
     * the way AMS mirrors it into `tesoliquidapredial_desc.cobro_papeleria`.
     *
     * @param array<int, array<string, int|float|bool>> $vigencias from summarizeAssessments()
     *
     * @return array<int, array<string, int|float|bool>>
     */
    public static function assignAdministrativeCharge(array $vigencias, float $cargo): array
    {
        if ($cargo <= 0 || $vigencias === []) {
            return $vigencias;
        }

        $ultima = 0;

        foreach ($vigencias as $indice => $vigencia) {
            if ($vigencia['vigencia'] > $vigencias[$ultima]['vigencia']) {
                $ultima = $indice;
            }
        }

        $vigencias[$ultima]['cargo_administrativo'] = ($vigencias[$ultima]['cargo_administrativo'] ?? 0.0) + $cargo;
        $vigencias[$ultima]['total_liquidacion'] += $cargo;

        return $vigencias;
    }

    /**
     * Income code of a fiscal year: urban or rural (cadastral codes starting
     * with 00 are rural), current year or a prior one.
     */
    public static function incomeCode(string $cedulaCatastral, bool $vigenciaActual): string
    {
        $esRural = substr($cedulaCatastral, 0, 2) === '00';

        if ($vigenciaActual) {
            return $esRural ? '03' : '01';
        }

        return $esRural ? '04' : '02';
    }

    /**
     * Concepts of an income code, read at that code's latest year.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function incomeConcepts(mysqli $con, string $codigo): array
    {
        $stmt = $con->prepare('SELECT codigo FROM tesoingresos_predial WHERE codigo = ?');
        $stmt->bind_param('s', $codigo);
        $stmt->execute();

        if (! $stmt->get_result()->fetch_assoc()) {
            throw new RuntimeException("No existe el ingreso predial con codigo {$codigo} (tesoingresos_predial).");
        }

        $stmt = $con->prepare(
            'SELECT * FROM tesoingresos_predial_det WHERE codigo = ?
             AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = ?)
             GROUP BY concepto ORDER BY concepto ASC'
        );
        $stmt->bind_param('ss', $codigo, $codigo);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Accounts of a concept, at that concept's own latest parametrization date.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function conceptAccounts(mysqli $con, string $concepto): array
    {
        $stmt = $con->prepare(
            "SELECT * FROM conceptoscontables_det WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'PR'
             AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det
                                 WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'PR')"
        );
        $stmt->bind_param('ss', $concepto, $concepto);
        $stmt->execute();

        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Budget amount of the predial itself for a fiscal year: the net predial,
     * less the environmental charge in the years AMS charged one, as v0.1 did.
     *
     * @param array<string, int|float|bool> $d one row of summarizeAssessments()
     */
    public static function predialBudget(array $d): float
    {
        $predial = (float) $d['predial'];
        $ambiental = (float) $d['ambiental'];
        $cobradoPorAms = array_key_exists('ambiental_cobrado', $d) ? (bool) $d['ambiental_cobrado'] : $ambiental > 0;

        return round($cobradoPorAms ? $predial - $ambiental : $predial, 2);
    }

    /**
     * Accounting and budget lines of one fiscal year. Pure: the chart arrives
     * through `$ingresos` and `$cuentasDe`, nothing is read or written here.
     *
     * @param array<string, int|float|bool> $d one row of summarizeAssessments()
     * @param array<int, array<string, mixed>> $ingresos rows of tesoingresos_predial_det for `$codigoIngreso`
     * @param callable(string): array<int, array<string, mixed>> $cuentasDe rows of conceptoscontables_det for a concept
     *
     * @return array{
     *     lineas: array<int, array{cuenta: string, detalle: string, debito: float, credito: float}>,
     *     presupuesto: array<int, array<string, mixed>>,
     *     contabilizado: array<string, bool>
     * }
     */
    public static function fiscalYearEntries(
        array $d,
        string $codigoIngreso,
        array $ingresos,
        callable $cuentasDe,
        string $cuentaDebito,
        int $vigenciaActual
    ): array {
        $lineas = [];
        $presupuesto = [];
        $contabilizado = [];
        $vigencia = $d['vigencia'];

        $debito = function (string $cuenta, string $detalle, float $valor) use (&$lineas): void {
            if ($valor != 0.0) {
                $lineas[] = ['cuenta' => $cuenta, 'detalle' => $detalle, 'debito' => $valor, 'credito' => 0.0];
            }
        };
        $credito = function (string $cuenta, string $detalle, float $valor) use (&$lineas): void {
            if ($valor != 0.0) {
                $lineas[] = ['cuenta' => $cuenta, 'detalle' => $detalle, 'debito' => 0.0, 'credito' => $valor];
            }
        };

        // Reconocimiento + ingreso: the income is recognized on the concept's accounts and collected on the cash account.
        $reconocimiento = function (
            array $cuentas,
            string $detalle,
            string $detalleRec,
            float $valor
        ) use (
            $debito,
            $credito,
            $cuentaDebito
        ): void {
            foreach ($cuentas as $cuenta) {
                if ($cuenta['credito'] === 'S') {
                    $credito((string) $cuenta['cuenta'], $detalleRec, $valor);

                    continue;
                }

                $debito((string) $cuenta['cuenta'], $detalleRec, $valor);
                $credito((string) $cuenta['cuenta'], $detalle, $valor);
                $debito($cuentaDebito, $detalle, $valor);
            }
        };

        // Ambiental: liability accounts (class 2) settle straight against the cash account.
        $ambiental = function (
            array $cuentas,
            string $detalle,
            string $detalleRec,
            float $valor
        ) use (
            $debito,
            $credito,
            $cuentaDebito,
            $reconocimiento
        ): void {
            foreach ($cuentas as $cuenta) {
                if (substr((string) $cuenta['cuenta'], 0, 1) !== '2') {
                    $reconocimiento([$cuenta], $detalle, $detalleRec, $valor);
                } elseif ($cuenta['credito'] === 'S') {
                    $credito((string) $cuenta['cuenta'], $detalle, $valor);
                    $debito($cuentaDebito, $detalle, $valor);
                }
            }
        };

        foreach ($ingresos as $ingreso) {
            $concepto = (string) $ingreso['concepto'];
            $valorPresupuesto = 0.0;
            $lineasAntes = count($lineas);

            switch ($concepto) {
                // Impuesto predial
                case '20':
                case '21':
                case '22':
                case '23':
                    $valorCredito = $d['predial'] + $d['predial_descuento'];
                    $detalle = (in_array($concepto, ['20', '21'], true)
                        ? 'Ingreso Impuesto Predial Vigente '
                        : 'Ingreso Impuesto Predial Otras Vigencias ') . $vigencia;

                    if ($valorCredito > 0) {
                        foreach ($cuentasDe($concepto) as $cuenta) {
                            if ($cuenta['debito'] === 'S') {
                                $credito((string) $cuenta['cuenta'], $detalle, $valorCredito);
                                $debito($cuentaDebito, $detalle, $d['predial']);
                            }
                        }
                    }

                    $valorPresupuesto = self::predialBudget($d);
                    break;

                    // Sobretasa ambiental
                case '24':
                case '25':
                    $valorPresupuesto = $d['ambiental'];

                    if ($d['ambiental'] > 0) {
                        $ambiental(
                            $cuentasDe($concepto),
                            'Ingreso sobretasa ambiental ' . $vigencia,
                            'Reconocimiento de Ingreso Sobretasa Ambiental ' . $vigencia,
                            $d['ambiental']
                        );
                    }
                    break;

                    // Sobretasa bomberil
                case '26':
                case '27':
                    $valorPresupuesto = $d['bomberil'];

                    if ($d['bomberil'] > 0) {
                        $reconocimiento(
                            $cuentasDe($concepto),
                            'Ingreso sobretasa Bomberil ' . $vigencia,
                            'Reconocimiento de Ingreso Sobretasa Bomberil ' . $vigencia,
                            $d['bomberil']
                        );
                    }
                    break;

                    // Descuento por pronto pago
                case '31':
                    if ($d['predial_descuento'] > 0) {
                        foreach ($cuentasDe($concepto) as $cuenta) {
                            if ($cuenta['credito'] === 'S') {
                                $debito((string) $cuenta['cuenta'], 'Descuento Pronto Pago Predial ' . $vigencia, $d['predial_descuento']);
                            }
                        }
                    }
                    break;

                    // Intereses predial
                case '28':
                    $valorPresupuesto = $d['predial_intereses'];

                    if ($d['predial_intereses'] > 0) {
                        $reconocimiento(
                            $cuentasDe($concepto),
                            'Intereses Predial ' . $vigencia,
                            'Reconocimiento Intereses Predial ' . $vigencia,
                            $d['predial_intereses']
                        );
                    }
                    break;

                    // Intereses sobretasa bomberil
                case '30':
                    $valorPresupuesto = $d['bomberil_intereses'];

                    if ($d['bomberil_intereses'] > 0) {
                        $reconocimiento(
                            $cuentasDe($concepto),
                            'Intereses sobretasa bomberil ' . $vigencia,
                            'Reconocimiento Intereses sobretasa bomberil ' . $vigencia,
                            $d['bomberil_intereses']
                        );
                    }
                    break;

                    // Intereses sobretasa ambiental
                case '29':
                    $valorPresupuesto = $d['ambiental_intereses'];

                    if ($d['ambiental_intereses'] > 0) {
                        $ambiental(
                            $cuentasDe($concepto),
                            'Intereses sobretasa ambiental ' . $vigencia,
                            'Reconocimiento Intereses sobretasa ambiental ' . $vigencia,
                            $d['ambiental_intereses']
                        );
                    }
                    break;

                    // Alumbrado publico
                case '34':
                    $valorPresupuesto = $d['alumbrado'];

                    if ($d['alumbrado'] > 0) {
                        $reconocimiento(
                            $cuentasDe($concepto),
                            'Ingreso Impuesto sobre el Servicio de Alumbrado Publico ' . $vigencia,
                            'Reconocimiento Ingreso Impuesto sobre el Servicio de Alumbrado Publico ' . $vigencia,
                            $d['alumbrado']
                        );
                    }
                    break;

                    // Cobro de papeleria (receipt fee): only tenants that configure the concept book it.
                case '35':
                    $cargo = (float) ($d['cargo_administrativo'] ?? 0.0);
                    $cuentas = $cargo > 0 ? $cuentasDe($concepto) : [];

                    if ($cuentas !== []) {
                        $valorPresupuesto = $cargo;
                        $reconocimiento(
                            $cuentas,
                            'Ingreso Impuesto sobre el Servicio de impresion de documentos ' . $vigencia,
                            'Reconocimiento de Ingreso Impuesto sobre el Servicio de impresion de documentos ' . $vigencia,
                            $cargo
                        );
                    }
                    break;
            }

            if (count($lineas) > $lineasAntes && isset(self::FIELD_BY_CONCEPT[$concepto])) {
                $contabilizado[self::FIELD_BY_CONCEPT[$concepto]] = true;
            }

            if ($valorPresupuesto > 0 && (string) ($ingreso['cuentapres'] ?? '') !== '') {
                $presupuesto[] = [
                    'cuenta' => $ingreso['cuentapres'],
                    'valor' => $valorPresupuesto,
                    'vigencia' => $vigenciaActual,
                    'ingreso' => $codigoIngreso,
                    'fuente' => $ingreso['fuente'],
                ];
            }
        }

        return ['lineas' => $lineas, 'presupuesto' => $presupuesto, 'contabilizado' => $contabilizado];
    }

    /**
     * Builds the receipt's accounting lines, budget lines and receipt detail
     * lines from the per-fiscal-year amounts, reading the chart through the two
     * callables. Nothing is written.
     *
     * @param callable(string): array<int, array<string, mixed>> $ingresosDe concepts of an income code
     * @param callable(string): array<int, array<string, mixed>> $cuentasDe accounts of a concept
     * @param array<int, array<string, int|float|bool>> $vigencias from summarizeAssessments()
     *
     * @return array{
     *     lineas: array<int, array{cuenta: string, detalle: string, debito: float, credito: float}>,
     *     presupuesto: array<int, array<string, mixed>>,
     *     recibo_det: array<int, array<string, mixed>>
     * }
     */
    public static function buildEntriesWith(
        callable $ingresosDe,
        callable $cuentasDe,
        string $cedulaCatastral,
        array $vigencias,
        string $cuentaDebito,
        int $vigenciaActual
    ): array {
        $lineas = [];
        $presupuesto = [];
        $reciboDet = [];

        foreach ($vigencias as $d) {
            $codigo = self::incomeCode($cedulaCatastral, (int) $d['vigencia'] === $vigenciaActual);
            $asientos = self::fiscalYearEntries(
                $d,
                $codigo,
                $ingresosDe($codigo),
                $cuentasDe,
                $cuentaDebito,
                $vigenciaActual
            );

            self::assertCovered($d, $asientos['contabilizado'], $codigo);

            $lineas = array_merge($lineas, $asientos['lineas']);
            $presupuesto = array_merge($presupuesto, $asientos['presupuesto']);
            $reciboDet[] = ['codigo' => $codigo, 'valor' => $d['total_liquidacion']];
        }

        return ['lineas' => $lineas, 'presupuesto' => $presupuesto, 'recibo_det' => $reciboDet];
    }

    /**
     * buildEntriesWith() over the tenant's chart.
     *
     * @param array<int, array<string, int|float|bool>> $vigencias from summarizeAssessments()
     *
     * @return array{
     *     lineas: array<int, array{cuenta: string, detalle: string, debito: float, credito: float}>,
     *     presupuesto: array<int, array<string, mixed>>,
     *     recibo_det: array<int, array<string, mixed>>
     * }
     */
    public static function buildEntries(
        mysqli $con,
        string $cedulaCatastral,
        array $vigencias,
        string $cuentaDebito,
        int $vigenciaActual
    ): array {
        $ingresos = [];
        $cuentas = [];

        $ingresosDe = function (string $codigo) use ($con, &$ingresos): array {
            return $ingresos[$codigo] = $ingresos[$codigo] ?? self::incomeConcepts($con, $codigo);
        };
        $cuentasDe = function (string $concepto) use ($con, &$cuentas): array {
            return $cuentas[$concepto] = $cuentas[$concepto] ?? self::conceptAccounts($con, $concepto);
        };

        return self::buildEntriesWith(
            $ingresosDe,
            $cuentasDe,
            $cedulaCatastral,
            $vigencias,
            $cuentaDebito,
            $vigenciaActual
        );
    }

    /**
     * The entries balance even when a concept is missing from the chart (that
     * money simply is not recorded), so every non-zero amount must have
     * produced lines. The receipt fee is the exception: a tenant without
     * concept 35 never booked it.
     *
     * @param array<string, int|float|bool> $d
     * @param array<string, bool> $contabilizado
     */
    public static function assertCovered(array $d, array $contabilizado, string $codigoIngreso): void
    {
        foreach (array_unique(array_values(self::FIELD_BY_CONCEPT)) as $campo) {
            if ($d[$campo] > 0 && empty($contabilizado[$campo])) {
                throw new RuntimeException(
                    "Vigencia {$d['vigencia']}: {$campo} ({$d[$campo]}) no genero ningun asiento; "
                    . "falta el concepto contable o su cuenta para el ingreso predial {$codigoIngreso}."
                );
            }
        }
    }

    /**
     * Entries must balance to the cent before anything is stored.
     *
     * @param array<int, array{debito: float, credito: float}> $lineas
     */
    public static function assertBalanced(array $lineas): void
    {
        if ($lineas === []) {
            throw new RuntimeException(
                'Los conceptos contables no generaron ningun asiento; revise tesoingresos_predial_det y conceptoscontables_det.'
            );
        }

        $debitos = round(array_sum(array_column($lineas, 'debito')), 2);
        $creditos = round(array_sum(array_column($lineas, 'credito')), 2);

        if ($debitos !== $creditos) {
            throw new RuntimeException("El asiento no cuadra: debitos {$debitos} vs creditos {$creditos}.");
        }
    }

    /**
     * Writes the receipt header, its accounting and budget lines. The caller
     * owns the transaction. Returns the new receipt id (`id_recibos`).
     *
     * Every NOT NULL column is given a value, so the inserts do not depend on
     * the server running without strict SQL mode.
     *
     * @param array{
     *     lineas: array<int, array<string, mixed>>,
     *     presupuesto: array<int, array<string, mixed>>,
     *     recibo_det: array<int, array<string, mixed>>
     * } $asientos
     */
    public static function recordReceipt(
        mysqli $con,
        array $asientos,
        string $concepto,
        float $total,
        string $tercero,
        string $cuentaBanco,
        int $idRecaudo,
        int $vigenciaActual
    ): int {
        $tipoMovimiento = self::MOVEMENT_TYPE;
        $descripcion = mb_substr($concepto, 0, 100);
        $stmt = $con->prepare(
            "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor,
                estado, tipo, descripcion, usuario, tipo_mov)
             VALUES (0, NOW(), ?, ?, 'banco', '', ?, ?, 'S', 1, ?, 'AMS', ?)"
        );
        $stmt->bind_param('iisdss', $vigenciaActual, $idRecaudo, $cuentaBanco, $total, $descripcion, $tipoMovimiento);
        $stmt->execute();
        $idRecibo = (int) $con->insert_id;

        $tipoComp = self::VOUCHER_TYPE;
        $stmt = $con->prepare(
            'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
             VALUES (?, ?, NOW(), ?, ?, ?, ?, 0, 1)'
        );
        $stmt->bind_param('iisddd', $idRecibo, $tipoComp, $concepto, $total, $total, $total);
        $stmt->execute();

        $idComp = "{$tipoComp} {$idRecibo}";
        $centroCosto = self::COST_CENTER;
        $vigencia = (string) $vigenciaActual;
        $stmt = $con->prepare(
            "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado,
                vigencia, tipo_comp, numerotipo, numacti, cantarticulo, bodega_ubicacion, cedula_catastral)
             VALUES (?, ?, ?, ?, ?, '', ?, ?, '1', ?, ?, ?, 0, 0, ' ', ' ')"
        );

        foreach ($asientos['lineas'] as $linea) {
            $stmt->bind_param(
                'sssssddsii',
                $idComp,
                $linea['cuenta'],
                $tercero,
                $centroCosto,
                $linea['detalle'],
                $linea['debito'],
                $linea['credito'],
                $vigencia,
                $tipoComp,
                $idRecibo
            );
            $stmt->execute();
        }

        $stmt = $con->prepare(
            "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio,
                seccion_presupuestal, medio_pago, vigencia_gasto)
             VALUES (?, ?, ?, ?, 'N', ?, ?, '', '16', 'CSF', '1')"
        );

        foreach ($asientos['presupuesto'] as $linea) {
            $vigenciaPresupuesto = (string) $linea['vigencia'];
            $stmt->bind_param(
                'sidsss',
                $linea['cuenta'],
                $idRecibo,
                $linea['valor'],
                $vigenciaPresupuesto,
                $linea['ingreso'],
                $linea['fuente']
            );
            $stmt->execute();
        }

        $stmt = $con->prepare("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')");

        foreach ($asientos['recibo_det'] as $linea) {
            $stmt->bind_param('isd', $idRecibo, $linea['codigo'], $linea['valor']);
            $stmt->execute();
        }

        return $idRecibo;
    }
}

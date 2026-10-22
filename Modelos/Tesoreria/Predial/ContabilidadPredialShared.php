<?php

/**
 * Accounting entries for a predial cash receipt ("recibo de caja", comprobante
 * type 5). Used by api/electronic-payment-voucher.php; kept apart from the
 * endpoint so the retired abono flow's replacement can reuse it.
 *
 * The concept-by-concept rules are the ones the retired abono flow
 * (`ContabilidadTrait::insertContabilidadCaja`, last at commit cac5a3a2b^)
 * applied, kept as they were: which accounts a concept hits comes from
 * `conceptoscontables_det`, and which income code / budget source it reports
 * under comes from `tesoingresos_predial_det`. Two differences:
 *   - amounts arrive in the payload (AMS already computed the liquidation)
 *     instead of being read from the local `tesoliquidapredial*` tables;
 *   - the entries are built first and checked for balance before anything is
 *     written, and every statement is prepared.
 */

const PREDIAL_TIPO_COMP_RECIBO_CAJA = 5;
const PREDIAL_CENTRO_COSTO = '01';

/** Which amount of a fiscal year each income concept accounts for. */
const PREDIAL_CAMPO_POR_CONCEPTO = [
    '20' => 'predial', '21' => 'predial', '22' => 'predial', '23' => 'predial',
    '24' => 'ambiental', '25' => 'ambiental',
    '26' => 'bomberil', '27' => 'bomberil',
    '28' => 'predial_intereses', '29' => 'ambiental_intereses', '30' => 'bomberil_intereses',
    '34' => 'alumbrado',
];

/**
 * Collapses an AMS assessment detail list into the per-fiscal-year amounts the
 * concept rules work with. `incentive_discount` is the prompt-payment discount
 * on the predial; `*_interest` is net of any interest discount.
 *
 * @param  array<int, array<string, mixed>>  $assessments
 * @return array<int, array<string, int|float>>
 */
function predial_resumen_por_vigencia(array $assessments): array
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
            'predial' => 0.0, 'predial_descuento' => 0.0, 'predial_intereses' => 0.0,
            'ambiental' => 0.0, 'ambiental_intereses' => 0.0,
            'bomberil' => 0.0, 'bomberil_intereses' => 0.0,
            'alumbrado' => 0.0, 'total_liquidacion' => 0.0,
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
 * @return array{codigo: string, nombre: string, ingresos: array<int, array<string, mixed>>}
 */
function predial_tipo_predio(mysqli $con, string $cedulaCatastral, bool $vigenciaActual): array
{
    $esRural = substr($cedulaCatastral, 0, 2) === '00';
    $codigo = $vigenciaActual ? ($esRural ? '03' : '01') : ($esRural ? '04' : '02');

    $stmt = $con->prepare('SELECT codigo, nombre FROM tesoingresos_predial WHERE codigo = ?');
    $stmt->bind_param('s', $codigo);
    $stmt->execute();
    $cabecera = $stmt->get_result()->fetch_assoc();

    if (! $cabecera) {
        throw new RuntimeException("No existe el ingreso predial con codigo {$codigo} (tesoingresos_predial).");
    }

    $stmt = $con->prepare(
        'SELECT * FROM tesoingresos_predial_det WHERE codigo = ?
         AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = ?)
         GROUP BY concepto ORDER BY concepto ASC'
    );
    $stmt->bind_param('ss', $codigo, $codigo);
    $stmt->execute();

    return [
        'codigo' => $cabecera['codigo'],
        'nombre' => $cabecera['nombre'],
        'ingresos' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC),
    ];
}

/**
 * Accounts of a concept, taken from the latest parametrization date of concept
 * 21 (the predial), as the original did for every concept.
 *
 * @return array<int, array<string, mixed>>
 */
function predial_cuentas_contables(mysqli $con, string $concepto): array
{
    $stmt = $con->prepare(
        "SELECT * FROM conceptoscontables_det WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'PR'
         AND fechainicial = (SELECT MAX(fechainicial) FROM conceptoscontables_det
                             WHERE estado = 'S' AND modulo = '4' AND codigo = '21' AND tipo = 'PR')"
    );
    $stmt->bind_param('s', $concepto);
    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Builds the receipt's accounting lines, budget lines and receipt detail lines
 * from the per-fiscal-year amounts. Nothing is written.
 *
 * @param  array<int, array<string, int|float>>  $vigencias  from predial_resumen_por_vigencia()
 * @param  array{cobro_ambiental?: string|null}  $parametros  row of tesoparametros
 * @return array{lineas: array<int, array{cuenta: string, detalle: string, debito: float, credito: float}>, presupuesto: array<int, array<string, mixed>>, recibo_det: array<int, array<string, mixed>>}
 */
function predial_construir_asientos(mysqli $con, string $cedulaCatastral, array $vigencias, array $parametros, string $cuentaDebito, int $vigenciaActual): array
{
    $lineas = [];
    $presupuesto = [];
    $reciboDet = [];

    $debito = function (string $cuenta, string $detalle, float $valor) use (&$lineas) {
        $lineas[] = ['cuenta' => $cuenta, 'detalle' => $detalle, 'debito' => $valor, 'credito' => 0.0];
    };
    $credito = function (string $cuenta, string $detalle, float $valor) use (&$lineas) {
        $lineas[] = ['cuenta' => $cuenta, 'detalle' => $detalle, 'debito' => 0.0, 'credito' => $valor];
    };

    /** Reconocimiento + ingreso pattern shared by bomberil and the interest concepts. */
    $conReconocimiento = function (array $cuentas, string $detalle, string $detalleRec, float $valor) use ($debito, $credito) {
        foreach ($cuentas as $cuenta) {
            if ($cuenta['credito'] === 'S') {
                $credito($cuenta['cuenta'], $detalleRec, $valor);
            } else {
                $debito($cuenta['cuenta'], $detalleRec, $valor);
                $credito($cuenta['cuenta'], $detalle, $valor);
                $debito($cuenta['cuenta'], $detalle, $valor);
            }
        }
    };

    /** Ambiental pattern: liability accounts (class 2) settle against the cash account. */
    $ambiental = function (array $cuentas, string $detalle, string $detalleRec, float $valor) use ($debito, $credito, $cuentaDebito, $conReconocimiento) {
        foreach ($cuentas as $cuenta) {
            if (substr($cuenta['cuenta'], 0, 1) === '2') {
                if ($cuenta['credito'] === 'S') {
                    $credito($cuenta['cuenta'], $detalle, $valor);
                    $debito($cuentaDebito, $detalle, $valor);
                }
            } else {
                $conReconocimiento([$cuenta], $detalle, $detalleRec, $valor);
            }
        }
    };

    foreach ($vigencias as $d) {
        $vigencia = $d['vigencia'];
        $tipo = predial_tipo_predio($con, $cedulaCatastral, $vigencia === $vigenciaActual);
        $reciboDet[] = ['codigo' => $tipo['codigo'], 'valor' => $d['total_liquidacion']];
        $contabilizado = [];

        foreach ($tipo['ingresos'] as $ingreso) {
            $concepto = (string) $ingreso['concepto'];
            $cuentas = predial_cuentas_contables($con, $concepto);
            $valorPresupuesto = 0.0;
            $lineasAntes = count(is_array($lineas ?? null) ? $lineas : []);

            if (in_array($concepto, ['20', '21', '22', '23'], true)) {
                $valorCredito = $d['predial'] + $d['predial_descuento'];
                $detalle = (in_array($concepto, ['20', '21'], true) ? 'Ingreso Impuesto Predial Vigente ' : 'Ingreso Impuesto Predial Otras Vigencias ').$vigencia;

                if ($valorCredito > 0) {
                    if (($parametros['cobro_ambiental'] ?? null) === 'S') {
                        $valorPresupuesto = $valorCredito - $d['ambiental'];
                    }

                    foreach ($cuentas as $cuenta) {
                        if ($cuenta['debito'] === 'S') {
                            $credito($cuenta['cuenta'], $detalle, $valorCredito);
                            $debito($cuentaDebito, $detalle, $d['predial']);
                        }
                    }
                }
            } elseif (in_array($concepto, ['24', '25'], true)) {
                $valorPresupuesto = $d['ambiental'];
                if ($d['ambiental'] > 0) {
                    $ambiental($cuentas, 'Ingreso sobretasa ambiental '.$vigencia, 'Reconocimiento de Ingreso Sobretasa Ambiental '.$vigencia, $d['ambiental']);
                }
            } elseif (in_array($concepto, ['26', '27'], true)) {
                $valorPresupuesto = $d['bomberil'];
                if ($d['bomberil'] > 0) {
                    $conReconocimiento($cuentas, 'Ingreso Sobretasa Bomberil '.$vigencia, 'Reconocimiento de Ingreso Sobretasa bomberil '.$vigencia, $d['bomberil']);
                }
            } elseif ($concepto === '31') {
                if ($d['predial_descuento'] > 0) {
                    foreach ($cuentas as $cuenta) {
                        if ($cuenta['credito'] === 'S') {
                            $debito($cuenta['cuenta'], 'Descuento Pronto Pago Predial '.$vigencia, $d['predial_descuento']);
                        }
                    }
                }
            } elseif ($concepto === '28') {
                $valorPresupuesto = $d['predial_intereses'];
                if ($d['predial_intereses'] > 0) {
                    $conReconocimiento($cuentas, 'Intereses Predial '.$vigencia, 'Reconocimiento Intereses Predial '.$vigencia, $d['predial_intereses']);
                }
            } elseif ($concepto === '30') {
                $valorPresupuesto = $d['bomberil_intereses'];
                if ($d['bomberil_intereses'] > 0) {
                    $conReconocimiento($cuentas, 'Intereses Bomberil '.$vigencia, 'Reconocimiento de Intereses Sobretasa Bomberil '.$vigencia, $d['bomberil_intereses']);
                }
            } elseif ($concepto === '29') {
                $valorPresupuesto = $d['ambiental_intereses'];
                if ($d['ambiental_intereses'] > 0) {
                    $ambiental($cuentas, 'Intereses sobretasa ambiental '.$vigencia, 'Reconocimiento de Intereses Sobretasa Ambiental '.$vigencia, $d['ambiental_intereses']);
                }
            } elseif ($concepto === '34' && $d['alumbrado'] > 0) {
                $valorPresupuesto = $d['alumbrado'];
                $detalle = 'Ingreso Impuesto sobre el Servicio de Alumbrado Publico '.$vigencia;
                $detalleRec = 'Reconocimiento de Ingreso Impuesto sobre el Servicio de Alumbrado Publico '.$vigencia;

                foreach ($cuentas as $cuenta) {
                    $credito($cuenta['cuenta'], $detalleRec, $d['alumbrado']);

                    if ($cuenta['credito'] !== 'S') {
                        $debito($cuenta['cuenta'], $detalle, $d['alumbrado']);
                        $credito($cuenta['cuenta'], $detalle, $d['alumbrado']);
                    }
                }
            }

            if (count(is_array($lineas ?? null) ? $lineas : []) > $lineasAntes && isset(PREDIAL_CAMPO_POR_CONCEPTO[$concepto])) {
                $contabilizado[PREDIAL_CAMPO_POR_CONCEPTO[$concepto]] = true;
            }

            if ($concepto !== '31' && $valorPresupuesto > 0) {
                $presupuesto[] = [
                    'cuenta' => $ingreso['cuentapres'],
                    'valor' => $valorPresupuesto,
                    'vigencia' => $vigenciaActual,
                    'ingreso' => $tipo['codigo'],
                    'fuente' => $ingreso['fuente'],
                ];
            }
        }

        predial_verificar_cobertura($d, $contabilizado, $tipo['codigo']);
    }

    return ['lineas' => $lineas, 'presupuesto' => $presupuesto, 'recibo_det' => $reciboDet];
}

/**
 * The entries balance even when a concept is missing from the chart (that money
 * simply is not recorded), so every non-zero amount must have produced lines.
 */
function predial_verificar_cobertura(array $d, array $contabilizado, string $codigoIngreso): void
{
    foreach (array_unique(array_values(PREDIAL_CAMPO_POR_CONCEPTO)) as $campo) {
        if ($d[$campo] > 0 && empty($contabilizado[$campo])) {
            throw new RuntimeException("Vigencia {$d['vigencia']}: {$campo} ({$d[$campo]}) no genero ningun asiento; falta el concepto contable o su cuenta para el ingreso predial {$codigoIngreso}.");
        }
    }
}

/**
 * Entries must balance to the cent before anything is stored.
 *
 * @param  array<int, array{debito: float, credito: float}>  $lineas
 */
function predial_verificar_balance(array $lineas): void
{
    if ($lineas === []) {
        throw new RuntimeException('Los conceptos contables no generaron ningun asiento; revise tesoingresos_predial_det y conceptoscontables_det.');
    }

    $debitos = round(array_sum(array_column($lineas, 'debito')), 2);
    $creditos = round(array_sum(array_column($lineas, 'credito')), 2);

    if ($debitos !== $creditos) {
        throw new RuntimeException("El asiento no cuadra: debitos {$debitos} vs creditos {$creditos}.");
    }
}

/**
 * Writes the receipt header, its accounting and budget lines. The caller owns
 * the transaction. Returns the new receipt id (`id_recibos`).
 *
 * @param  array{lineas: array<int, array<string, mixed>>, presupuesto: array<int, array<string, mixed>>, recibo_det: array<int, array<string, mixed>>}  $asientos
 */
function predial_registrar_recibo_caja(mysqli $con, array $asientos, string $concepto, float $total, string $tercero, string $cuentaBanco, int $idRecaudo, int $vigenciaActual): int
{
    $stmt = $con->prepare(
        "INSERT INTO tesoreciboscaja (fecha, vigencia, id_recaudo, recaudado, cuentabanco, valor, estado, tipo, descripcion, usuario)
         VALUES (NOW(), ?, ?, 'banco', ?, ?, 'S', 1, ?, 'AMS')"
    );
    $stmt->bind_param('sisds', $vigenciaActual, $idRecaudo, $cuentaBanco, $total, $concepto);
    $stmt->execute();
    $idRecibo = $con->insert_id;

    $tipoComp = PREDIAL_TIPO_COMP_RECIBO_CAJA;
    $stmt = $con->prepare(
        'INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
         VALUES (?, ?, NOW(), ?, 0, ?, ?, 0, 1)'
    );
    $stmt->bind_param('iisdd', $idRecibo, $tipoComp, $concepto, $total, $total);
    $stmt->execute();

    $idComp = "{$tipoComp} {$idRecibo}";
    $centroCosto = PREDIAL_CENTRO_COSTO;
    $stmt = $con->prepare(
        "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia)
         VALUES (?, ?, ?, ?, ?, ?, ?, '1', ?)"
    );
    foreach ($asientos['lineas'] as $linea) {
        $stmt->bind_param('sssssddi', $idComp, $linea['cuenta'], $tercero, $centroCosto, $linea['detalle'], $linea['debito'], $linea['credito'], $vigenciaActual);
        $stmt->execute();
    }

    $stmt = $con->prepare(
        "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, seccion_presupuestal, medio_pago, vigencia_gasto)
         VALUES (?, ?, ?, ?, 'N', ?, ?, '16', 'CSF', '1')"
    );
    foreach ($asientos['presupuesto'] as $linea) {
        $stmt->bind_param('sidiss', $linea['cuenta'], $idRecibo, $linea['valor'], $linea['vigencia'], $linea['ingreso'], $linea['fuente']);
        $stmt->execute();
    }

    $stmt = $con->prepare("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')");
    foreach ($asientos['recibo_det'] as $linea) {
        $stmt->bind_param('isd', $idRecibo, $linea['codigo'], $linea['valor']);
        $stmt->execute();
    }

    return $idRecibo;
}

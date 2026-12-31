<?php

/**
 * Accounting entries for an Industria y Comercio (ICA) cash receipt ("recibo de
 * caja", comprobante type 5, tesoreciboscaja.tipo = 2). Used by
 * api/ica-electronic-payment-voucher.php and api/ica-pending-liquidations.php.
 *
 * The concept-by-concept rules are the ones the clerk screen applies in
 * teso-recibocaja.php (case 2, "INDUSTRIA Y COMERCIO"): which accounts a concept
 * hits comes from `conceptoscontables_det` (modulo 4), which concepts a given
 * income type reports comes from `tesoingresos_ica_det`, and the budget split
 * comes from `tesoingresos_ica_presupuesto`. Differences from the clerk screen,
 * all deliberate:
 *   - columns are read by name (the screen reads `tesoindustria_det` by position);
 *   - every lookup filters `tipo_mov = '201'` (a reversal writes a 401 copy with
 *     the same id_industria) and every statement is prepared;
 *   - every component, interest and advance included, is divided by `ncuotas`
 *     (the screen divides only some of them);
 *   - the receipt id comes from insert_id, not MAX+1, and everything is written
 *     inside the caller's transaction;
 *   - a result that does not reconcile with the amount paid is refused instead
 *     of being absorbed by the rounding adjustment.
 */

use Modules\Contabilidad\Comprobante\MissingAccounts;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\AmountMismatch;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

const ICA_TIPO_COMP_RECIBO_CAJA = 5;
const ICA_TIPO_RECIBO = 2;
const ICA_CENTRO_COSTO = '01';
const ICA_SECCION_PRESUPUESTAL_DEFECTO = '16';

/** Largest difference (in pesos) the rounding adjustment may absorb. */
const ICA_TOLERANCIA_REDONDEO = 1.0;

/**
 * An open (estado S, tipo_mov 201) liquidation with its figures, or null.
 * Pass $paraActualizar inside a transaction to lock the header row.
 *
 * @return array{liq: array<string, mixed>, det: array<string, mixed>}|null
 */
function ica_cargar_liquidacion(mysqli $con, int $idIndustria, bool $paraActualizar = false): ?array
{
    $lock = $paraActualizar ? ' FOR UPDATE' : '';

    $stmt = $con->prepare("SELECT * FROM tesoindustria WHERE id_industria = ? AND tipo_mov = '201' AND estado = 'S'{$lock}");
    $stmt->bind_param('i', $idIndustria);
    $stmt->execute();
    $liq = $stmt->get_result()->fetch_assoc();

    if (! $liq) {
        return null;
    }

    $stmt = $con->prepare("SELECT * FROM tesoindustria_det WHERE id_industria = ? ORDER BY estado = 'S' DESC LIMIT 1");
    $stmt->bind_param('i', $idIndustria);
    $stmt->execute();
    $det = $stmt->get_result()->fetch_assoc();

    if (! $det) {
        return null;
    }

    return ['liq' => $liq, 'det' => $det];
}

/** Value of one installment of the liquidation, as the cash desk charges it. */
function ica_valor_cuota(array $liq): float
{
    $ncuotas = max(1, (int) $liq['ncuotas']);

    return round((float) $liq['valortotal'] / $ncuotas, 2);
}

/**
 * Splits the installment into the amounts each income concept accounts for,
 * netting retentions and advances against ICA first, then sanciones, avisos
 * and bomberil, as the clerk screen does.
 *
 * @param  array<string, mixed>  $liq
 * @param  array<string, mixed>  $det
 * @param  array<string, mixed>  $parametros  tesoparametros row (discount flags)
 * @return array<string, float>
 */
function ica_calcular_componentes(array $liq, array $det, array $parametros): array
{
    $n = static fn (string $campo): float => (float) ($det[$campo] ?? 0);

    $ncuotas = max(1, (int) $liq['ncuotas']);

    $industria = $n('industria') + $n('formulario_id39');
    $avisos = $n('avisos');
    $bomberil = $n('bomberil');
    $retenciones = $n('retenciones');
    $sanciones = $n('sanciones');
    $antivigact = $n('antivigact');
    $antivigant = $n('antivigant');
    $saldoAFavor = $n('formulario_id32');
    $exoneracion = $n('formulario_id26');
    $autoretencion = $n('formulario_id28');

    // Interest: split per tax when the liquidation stored the split, otherwise all of it is ICA's.
    $intereses = $n('formulario_id37');
    $interesesInd = $n('formulario_id37a');
    $interesesAvi = $n('formulario_id37b');
    $interesesBom = $n('formulario_id37c');

    if ($intereses > 0 && ($interesesInd + $interesesAvi + $interesesBom) <= 0) {
        $interesesInd = $intereses;
    }

    // Discounts: stored split, otherwise the percentage on the taxes the parameters flag.
    $descuentoInd = $n('formulario_id36a');
    $descuentoAvi = $n('formulario_id36b');
    $descuentoBom = $n('formulario_id36c');

    if (($n('formulario_id36') > 0 || $n('vadescuento') > 0) && ($descuentoInd + $descuentoAvi + $descuentoBom) <= 0) {
        $porcentaje = $n('vadescuento') / 100;
        $descuentoInd = ($parametros['desindustria'] ?? 'N') === 'S' ? $industria * $porcentaje : 0.0;
        $descuentoAvi = ($parametros['desavisos'] ?? 'N') === 'S' ? $avisos * $porcentaje : 0.0;
        $descuentoBom = ($parametros['desbomberil'] ?? 'N') === 'S' ? $bomberil * $porcentaje : 0.0;
    }

    $anticipo = $antivigact - $retenciones - $antivigant - $saldoAFavor - $exoneracion - $autoretencion;

    $totalIca = $industria - $descuentoInd + ($anticipo < 0 ? $anticipo : 0.0);
    $totalSanciones = $sanciones + ($totalIca < 0 ? $totalIca : 0.0);
    $totalAvisos = $avisos + $interesesAvi - $descuentoAvi + ($totalSanciones < 0 ? $totalSanciones : 0.0);
    $totalBomberil = $bomberil + $interesesBom - $descuentoBom + ($totalAvisos < 0 ? $totalAvisos : 0.0);

    $componentes = [
        'ica' => $totalIca,
        'sanciones' => $totalSanciones,
        'avisos' => $totalAvisos,
        'bomberil' => $totalBomberil,
        'anticipo' => max($anticipo, 0.0),
        'intereses_ica' => $intereses > 0 ? $interesesInd : 0.0,
        'intereses_avisos' => $interesesAvi,
        'intereses_bomberil' => $interesesBom,
    ];

    foreach ($componentes as $nombre => $valor) {
        if ($valor < -0.005) {
            throw new InvalidPayloadException("La liquidación {$liq['id_industria']} deja un saldo negativo en {$nombre}; debe registrarse el recibo en caja.");
        }

        $componentes[$nombre] = round($valor / $ncuotas, 2);
    }

    return $componentes;
}

/**
 * Concepts (00 sanciones, 04 industria, 05 avisos, 06 bomberil, P12 anticipo,
 * P16 intereses industria) the income type reports. The clerk screen always
 * adds income 04's concepts to the list, so that is kept.
 *
 * @return array<int, string>
 */
function ica_conceptos_del_ingreso(mysqli $con, string $codigoIngreso): array
{
    $stmt = $con->prepare(
        "SELECT DISTINCT concepto FROM tesoingresos_ica_det
         WHERE (codigo = ? OR codigo = '04')
           AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = ? OR codigo = '04')
         ORDER BY concepto"
    );
    $stmt->bind_param('ss', $codigoIngreso, $codigoIngreso);
    $stmt->execute();

    return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'concepto');
}

/**
 * Accounts of a concept in the chart (modulo 4) at the date of the receipt.
 *
 * @return array<int, string>
 */
function ica_cuentas_del_concepto(mysqli $con, string $concepto, string $debito, string $fecha): array
{
    $stmt = $con->prepare(
        "SELECT cuenta FROM conceptoscontables_det
         WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C' AND tipocuenta = 'N' AND debito = ?
           AND fechainicial = (
               SELECT MAX(fechainicial) FROM conceptoscontables_det
               WHERE estado = 'S' AND modulo = '4' AND codigo = ? AND tipo = 'C' AND tipocuenta = 'N' AND debito = ? AND fechainicial <= ?
           )"
    );
    $stmt->bind_param('sssss', $concepto, $debito, $concepto, $debito, $fecha);
    $stmt->execute();

    return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'cuenta');
}

/**
 * Builds, without writing anything, the accounting lines, budget lines and
 * receipt detail for one installment paid in full.
 *
 * @param  array<string, mixed>  $liq
 * @param  array<string, float>  $c  from ica_calcular_componentes()
 * @return array{lineas: array<int, array<string, mixed>>, presupuesto: array<int, array<string, mixed>>, recibo_det: array<int, array<string, mixed>>}
 */
function ica_construir_asientos(mysqli $con, array $liq, array $c, string $cuentaDebito, float $monto, string $fecha, int $vigenciaPago): array
{
    $codigoIngreso = (string) $liq['tipoingreso'];
    $ano = (string) $liq['ageliquidado'];

    // concept => [amount, debit flag in the chart, line detail]
    $reglas = [
        '00' => [$c['sanciones'], 'S', "Sanciones ICA {$ano}"],
        '04' => [$c['ica'], 'S', "Industria y Comercio {$ano}"],
        '05' => [$c['avisos'], 'S', "Avisos y Tableros {$ano}"],
        '06' => [$c['bomberil'], 'S', "Bomberil {$ano}"],
        'P12' => [$c['anticipo'], 'N', "Anticipo vigencia Actual {$ano}"],
        'P16' => [$c['intereses_ica'], 'S', "Intereses Industria y Comercio {$ano}"],
    ];

    $lineas = [];
    $cobradoEnBanco = 0.0;
    $conceptos = ica_conceptos_del_ingreso($con, $codigoIngreso);

    foreach ($reglas as $concepto => [$valor]) {
        if ($valor > 0 && ! in_array((string) $concepto, $conceptos, true)) {
            throw new MissingAccounts("El ingreso ICA {$codigoIngreso} no tiene el concepto {$concepto} (tesoingresos_ica_det).", ["concepto {$concepto} del ingreso ICA {$codigoIngreso}"]);
        }
    }

    foreach ($conceptos as $concepto) {
        if (! isset($reglas[$concepto])) {
            continue;
        }

        [$valor, $debito, $detalle] = $reglas[$concepto];

        if ($valor <= 0) {
            continue;
        }

        $cuentas = ica_cuentas_del_concepto($con, $concepto, $debito, $fecha);

        if ($cuentas === []) {
            throw new MissingAccounts("Falta el concepto contable {$concepto} (módulo 4) para el ingreso ICA {$codigoIngreso}.", ["concepto {$concepto}"]);
        }

        foreach ($cuentas as $cuenta) {
            $lineas[] = ['cuenta' => $cuenta, 'detalle' => $detalle, 'debito' => 0.0, 'credito' => $valor];
            $lineas[] = ['cuenta' => $cuentaDebito, 'detalle' => "{$detalle} banco", 'debito' => $valor, 'credito' => 0.0];
            $cobradoEnBanco += $valor;
        }
    }

    $diferencia = round($monto - $cobradoEnBanco, 2);

    if (abs($diferencia) > ICA_TOLERANCIA_REDONDEO) {
        throw new AmountMismatch("Los asientos ({$cobradoEnBanco}) no concilian con el valor pagado ({$monto}) de la liquidación {$liq['id_industria']}.");
    }

    if ($diferencia !== 0.0) {
        $cuentaRedondeo = ica_cuenta_redondeo($con);
        $absoluta = abs($diferencia);

        $lineas[] = ['cuenta' => $cuentaDebito, 'detalle' => 'AJUSTE DE REDONDEO', 'debito' => $diferencia > 0 ? $absoluta : 0.0, 'credito' => $diferencia > 0 ? 0.0 : $absoluta];
        $lineas[] = ['cuenta' => $cuentaRedondeo, 'detalle' => 'AJUSTE DE REDONDEO', 'debito' => $diferencia > 0 ? 0.0 : $absoluta, 'credito' => $diferencia > 0 ? $absoluta : 0.0];
    }

    return [
        'lineas' => $lineas,
        'presupuesto' => ica_construir_presupuesto($con, $codigoIngreso, $c, $vigenciaPago),
        'recibo_det' => [['codigo' => $codigoIngreso, 'valor' => $monto]],
    ];
}

function ica_cuenta_redondeo(mysqli $con): string
{
    $row = $con->query("SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_MILES' LIMIT 1")->fetch_assoc();

    if (! $row || (string) $row['valor_inicial'] === '') {
        throw new MissingAccounts('Falta el dominio CUENTA_MILES para el ajuste de redondeo.', ['CUENTA_MILES']);
    }

    return (string) $row['valor_inicial'];
}

/**
 * Budget split: `tesoingresos_ica_presupuesto` percentages when configured,
 * otherwise the single account per concept in `tesoingresos_ica_det`.
 *
 * @param  array<string, float>  $c
 * @return array<int, array<string, mixed>>
 */
function ica_construir_presupuesto(mysqli $con, string $codigoIngreso, array $c, int $vigenciaPago): array
{
    $base = [
        '00' => $c['sanciones'],
        '04' => $c['ica'],
        '05' => $c['avisos'],
        '06' => $c['bomberil'],
        'P04' => $c['intereses_bomberil'],
        'P16' => $c['intereses_ica'],
        'P17' => $c['intereses_avisos'],
    ];

    $presupuesto = [];

    $stmt = $con->prepare(
        'SELECT concepto, porcentaje, cuentapres, fuente, seccion_presupuestal FROM tesoingresos_ica_presupuesto
         WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_presupuesto WHERE codigo = ?)
         ORDER BY concepto ASC'
    );
    $stmt->bind_param('ss', $codigoIngreso, $codigoIngreso);
    $stmt->execute();
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($filas as $fila) {
        $valor = round(($base[$fila['concepto']] ?? 0.0) * (float) $fila['porcentaje'] / 100, 0);

        if ($valor > 0) {
            $presupuesto[] = [
                'cuenta' => $fila['cuentapres'], 'valor' => $valor, 'vigencia' => $vigenciaPago,
                'ingreso' => $fila['concepto'], 'fuente' => $fila['fuente'],
                'seccion' => $fila['seccion_presupuestal'] !== '' ? $fila['seccion_presupuestal'] : ICA_SECCION_PRESUPUESTAL_DEFECTO,
            ];
        }
    }

    if ($filas !== []) {
        return $presupuesto;
    }

    $stmt = $con->prepare(
        'SELECT concepto, cuentapres, fuente FROM tesoingresos_ica_det
         WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = ?)
         ORDER BY concepto'
    );
    $stmt->bind_param('ss', $codigoIngreso, $codigoIngreso);
    $stmt->execute();

    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $fila) {
        $valor = $base[$fila['concepto']] ?? 0.0;

        if ($valor > 0) {
            $presupuesto[] = [
                'cuenta' => $fila['cuentapres'], 'valor' => $valor, 'vigencia' => $vigenciaPago,
                'ingreso' => $fila['concepto'], 'fuente' => $fila['fuente'], 'seccion' => ICA_SECCION_PRESUPUESTAL_DEFECTO,
            ];
        }
    }

    return $presupuesto;
}

/**
 * Entries must balance to the cent before anything is stored.
 *
 * @param  array<int, array{debito: float, credito: float}>  $lineas
 */
function ica_verificar_balance(array $lineas): void
{
    if ($lineas === []) {
        throw new MissingAccounts('Los conceptos contables no generaron ningún asiento; revise tesoingresos_ica_det y conceptoscontables_det.');
    }

    $debitos = round(array_sum(array_column($lineas, 'debito')), 2);
    $creditos = round(array_sum(array_column($lineas, 'credito')), 2);

    if ($debitos !== $creditos) {
        throw new MissingAccounts("El asiento no cuadra: débitos {$debitos} y créditos {$creditos}. Revise las cuentas de los conceptos contables.");
    }
}

/**
 * Writes the receipt header, its accounting and budget lines, and advances the
 * liquidation (`pagos`, and `estado` P on the last installment). The caller owns
 * the transaction and must have locked the liquidation (ica_cargar_liquidacion
 * with $paraActualizar). Returns the new receipt id (`id_recibos`). The type 5
 * voucher is written through Modules\Contabilidad\Comprobante\ComprobanteStore with the
 * caller's guard.
 *
 * @param  array<string, mixed>  $liq
 * @param  array{lineas: array<int, array<string, mixed>>, presupuesto: array<int, array<string, mixed>>, recibo_det: array<int, array<string, mixed>>}  $asientos
 */
function ica_registrar_recibo_caja(mysqli $con, array $liq, array $asientos, int $cuota, string $concepto, float $monto, string $cuentaBanco, string $fecha, int $vigenciaPago, \Modules\Contabilidad\Comprobante\WriteGuard $guard): int
{
    $idIndustria = (int) $liq['id_industria'];
    $tercero = (string) $liq['tercero'];

    $tipoRecibo = (string) ICA_TIPO_RECIBO;
    $stmt = $con->prepare(
        "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov)
         VALUES (0, ?, ?, ?, 'banco', '', ?, ?, 'S', ?, ?, 'AMS', '')"
    );
    $stmt->bind_param('siisdss', $fecha, $vigenciaPago, $idIndustria, $cuentaBanco, $monto, $tipoRecibo, $concepto);
    $stmt->execute();
    $idRecibo = $con->insert_id;

    $lineas = array_map(
        fn (array $linea): \Modules\Contabilidad\Comprobante\ComprobanteLine => \Modules\Contabilidad\Comprobante\ComprobanteLine::of(
            (string) $linea['cuenta'],
            $tercero,
            ICA_CENTRO_COSTO,
            (string) $linea['detalle'],
            (float) $linea['debito'],
            (float) $linea['credito']
        ),
        $asientos['lineas']
    );
    $idComprobante = (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))
        ->create(ICA_TIPO_COMP_RECIBO_CAJA, $idRecibo, $fecha, $concepto, $lineas, \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit, $guard)
        ->headerId;

    $stmt = $con->prepare('UPDATE tesoreciboscaja SET id_comp = ? WHERE id_recibos = ?');
    $stmt->bind_param('ii', $idComprobante, $idRecibo);
    $stmt->execute();

    $stmt = $con->prepare(
        "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, seccion_presupuestal, medio_pago, vigencia_gasto)
         VALUES (?, ?, ?, ?, 'N', ?, ?, ?, 'CSF', '1')"
    );
    foreach ($asientos['presupuesto'] as $linea) {
        $stmt->bind_param('sidisss', $linea['cuenta'], $idRecibo, $linea['valor'], $linea['vigencia'], $linea['ingreso'], $linea['fuente'], $linea['seccion']);
        $stmt->execute();
    }

    $stmt = $con->prepare("INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado) VALUES (?, ?, ?, 'S')");
    foreach ($asientos['recibo_det'] as $linea) {
        $stmt->bind_param('isd', $idRecibo, $linea['codigo'], $linea['valor']);
        $stmt->execute();
    }

    $esUltimaCuota = $cuota >= (int) $liq['ncuotas'];
    $estado = $esUltimaCuota ? 'P' : 'S';
    $cuotaAnterior = $cuota - 1;
    $stmt = $con->prepare("UPDATE tesoindustria SET pagos = ?, estado = ? WHERE id_industria = ? AND tipo_mov = '201' AND estado = 'S' AND pagos = ?");
    $stmt->bind_param('isii', $cuota, $estado, $idIndustria, $cuotaAnterior);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {
        throw new InvalidPayloadException("La liquidación {$idIndustria} ya no está en la cuota {$cuota}.");
    }

    return $idRecibo;
}

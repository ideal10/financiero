<?php

namespace App\Treasury\PropertyTax\Agreements;

use AMS\ApiException;
use AMS\PropertyTax;
use App\Treasury\PropertyTax\Accounting\CashReceiptAccounting;
use Exception;
use mysqli;
use Throwable;

/**
 * Abonos (agreement installment payments) recorded at the financiero cash
 * desk (tesoreria/predial_abonos/crear/teso-abonosPredialCrear.php).
 *
 * AMS owns the agreement: every abono is first recorded there as an
 * AgreementPayment, and its consecutive numbers the abono (`id_abono`) and its
 * comprobantes (type 34 and its reversal 2034). The DFU migration gave every
 * legacy abono the AMS consecutive `id_abono`, so one number links both
 * systems, and abonos booked from AMS (api/agreement-payment-voucher.php)
 * share the same type 34 series without colliding.
 *
 * Local writes run in one transaction. When they fail after AMS recorded the
 * payment, the AMS payment is reversed; a reversal reaches AMS last, so a
 * failure there leaves nothing changed locally.
 *
 * The receipt of the fiscal years an abono settles is built with the shared
 * predial rules (CashReceiptAccounting), the same ones the electronic and AMS
 * agreement receipts use.
 */
class AbonoService
{
    public const VOUCHER_TYPE = 34;

    public const REVERSAL_VOUCHER_TYPE = 2034;

    private const COST_CENTER = '01';

    private const VOUCHER_STATE = 1;

    private const VOUCHER_DIFFERENCE = 0;

    /** @var mysqli */
    private $con;

    /** @var PropertyTax|null */
    private $ams;

    public function __construct(mysqli $con, ?PropertyTax $ams = null)
    {
        $this->con = $con;
        $this->ams = $ams;
    }

    /**
     * Records an abono: the AMS payment, the abono and its fiscal years, the
     * receipt for the years it settles and both comprobantes.
     *
     * @param array<string, mixed> $data what the abono screen posts: cuenta, recaudado, abono, acuerdo
     *
     * @return int the abono's consecutive (the AMS payment consecutive)
     */
    public function record(string $usuario, array $data, string $movimiento, string $estado, string $fecha): int
    {
        $parametros = $this->treasuryAccounts();
        $cuentaBanco = $data['cuenta'];
        $acuerdo = $data['acuerdo'];
        $acuerdo['concepto'] = ucfirst($acuerdo['concepto']);
        $abono = $data['abono'];
        $recaudado = $data['recaudado'];
        $codCatastral = $acuerdo['codigo'];
        $cuenta = $recaudado == 'banco' ? $cuentaBanco['cuenta'] : $parametros['cuentacaja'];
        $cuentaPuente = (string) ($parametros['cuentapuente'] ?? '');

        if ($cuentaPuente === '' || (string) $cuenta === '') {
            throw new Exception('Configure la cuenta puente y la cuenta de caja en los parámetros de tesorería.');
        }

        $detalle = is_array($acuerdo['detalle'] ?? null) ? $acuerdo['detalle'] : [];
        $vigenciasSaldadas = array_values(array_filter($detalle, function ($e) {
            return $e['estado'] == 'P' && $e['is_pago'] != 1;
        }));
        $acuerdo['detalle'] = $vigenciasSaldadas;
        $totalCaja = 0;

        foreach ($vigenciasSaldadas as $vigencia) {
            $totalCaja += $vigencia['total_liquidacion'];
        }

        // The receipt entries are built before anything is written, so the abono can still be refused.
        $asientos = null;

        if (count($vigenciasSaldadas) > 0) {
            $asientos = $this->buildCashEntries($codCatastral, $cuentaPuente, $vigenciasSaldadas);
        }

        // The AMS payment's consecutive numbers the abono.
        $pago = $this->recordAmsPayment($acuerdo, (float) $abono);
        $consecutivo = (int) $pago['liquidacion'];

        $this->con->begin_transaction();

        try {
            $sql = "SELECT COUNT(*) AS total FROM tesoabono WHERE id_abono = $consecutivo AND tipomovimiento = '201'";

            if ((int) $this->con->query($sql)->fetch_assoc()['total'] > 0) {
                throw new Exception("Ya existe un abono con el número $consecutivo que AMS asignó al pago.");
            }

            $sql = "INSERT INTO tesoabono(id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, cierre,
                    recaudado, cuentacaja, cuentabanco, usuario, recibo)
                VALUES (
                    $consecutivo,
                    {$acuerdo['id']},
                    '$fecha',
                    '{$acuerdo['documento']}',
                    $abono,
                    '{$acuerdo['concepto']}',
                    '$estado',
                    '$movimiento',
                    $consecutivo,
                    '$recaudado',
                    '',
                    '$cuenta',
                    '$usuario',
                    0
                )";
            mysqli_query($this->con, $sql);

            $voucher = [
                'id' => $consecutivo,
                'concepto' => $acuerdo['concepto'],
                'abono' => $abono,
                'tipo_comp' => self::VOUCHER_TYPE,
                'vigencia' => $acuerdo['vigencia'],
                'cuenta' => $cuentaBanco['cuenta'],
                'tercero' => $acuerdo['documento'],
                'str_tipo_comp' => self::VOUCHER_TYPE . ' ' . $consecutivo,
                'cuenta_puente' => $cuentaPuente,
            ];

            if ($asientos !== null) {
                $this->insertAbonoDetail($consecutivo, $codCatastral, $vigenciasSaldadas, (int) $acuerdo['id']);
                $idRecibo = $this->insertReceipt($consecutivo, $consecutivo, $pago['concepto'], $cuenta, $totalCaja, $recaudado);
                $this->recordReceiptVoucher($idRecibo, $pago['concepto'], $totalCaja, $acuerdo['documento'], $asientos);
            }

            $this->recordAbonoVoucher($voucher, $fecha);
            $this->con->commit();
        } catch (Throwable $e) {
            $this->con->rollback();

            try {
                $this->ams()->reverseAgreementPayment($consecutivo);
            } catch (Throwable $r) {
                throw new Exception(
                    "No se guardó el abono ({$e->getMessage()}), y el pago $consecutivo que quedó registrado en AMS "
                    . "no se pudo reversar ({$r->getMessage()}). Reverse ese pago en AMS.",
                    0,
                    $e
                );
            }

            throw $e;
        }

        \insertAuditoria('teso_auditoria', 'teso_funciones_id', 3, 'Crear', $consecutivo);

        return $consecutivo;
    }

    /**
     * Reverses an abono: its fiscal years, receipt and comprobantes locally,
     * then its AMS payment.
     *
     * @return int the reversal's consecutive
     */
    public function reverse(
        int $idAbono,
        string $usuario,
        string $movimiento,
        string $estado,
        string $descripcion,
        string $fechaReversion
    ): int {
        $abono = $this->findAbono($idAbono);

        if (empty($abono['id_abono'])) {
            throw new Exception("El abono $idAbono no existe o ya fue reversado.");
        }

        $pagoAms = $this->amsPaymentOf($abono);
        $cuentaPuente = $this->treasuryAccounts()['cuentapuente'];
        $detalle = $abono['detalle'];
        $consecutivo = $this->lastAbonoNumber() + 1;

        $this->con->begin_transaction();

        try {
            $sql = "UPDATE tesoabono SET estado = '$estado' WHERE tipomovimiento = '201' AND id_abono = $idAbono";
            mysqli_query($this->con, $sql);

            $sql = "INSERT INTO tesoabono(id_abono, idacuerdo, fecha, tercero, valortotal, concepto, estado, tipomovimiento, usuario,
                    cierre, recaudado, cuentacaja, cuentabanco, recibo)
                VALUES (
                    $consecutivo,
                    {$abono['idacuerdo']},
                    '$fechaReversion',
                    '{$abono['tercero']}',
                    {$abono['valortotal']},
                    '$descripcion',
                    'S',
                    '$movimiento',
                    '$usuario',
                    " . (int) $abono['cierre'] . ",
                    '{$abono['recaudado']}',
                    '',
                    '{$abono['cuentabanco']}',
                    " . (int) $abono['recibo'] . '
                )';
            mysqli_query($this->con, $sql);

            $voucher = [
                'id' => $idAbono,
                'numerotipo' => $consecutivo,
                'concepto' => $descripcion,
                'abono' => $abono['valortotal'],
                'tipo_comp' => self::REVERSAL_VOUCHER_TYPE,
                'tipo_comp_abono' => self::VOUCHER_TYPE,
                'vigencia' => $abono['vigencia'],
                'cuenta' => $abono['cuentabanco'],
                'tercero' => $abono['tercero'],
                'str_tipo_comp' => self::REVERSAL_VOUCHER_TYPE . ' ' . $consecutivo,
                'cuenta_puente' => $cuentaPuente,
            ];

            if (! empty($detalle)) {
                $sql = "UPDATE tesoabono_det SET estado = '$estado'
                    WHERE tipomovimiento = '201' AND estado = 'S' AND id_abono = $idAbono";
                mysqli_query($this->con, $sql);

                foreach ($detalle as $det) {
                    $sql = "INSERT INTO tesoabono_det(id_abono, vigencia, codcatastral, valor, estado, tipomovimiento)
                        VALUES ($consecutivo, '$det[vigencia]', '$det[codcatastral]', '$det[valor]', 'S', '401')";
                    mysqli_query($this->con, $sql);

                    // The agreement's fiscal year is owed again.
                    $sql = "UPDATE tesoacuerdopredial_det SET estado = 'S'
                        WHERE idacuerdo = '$abono[idacuerdo]' AND vigencia = '$det[vigencia]'";
                    mysqli_query($this->con, $sql);
                }
            }

            if ((int) $abono['recibo'] > 0) {
                $recibo = $this->annulReceipt((int) $abono['recibo']);
                $this->reverseReceiptVoucher((int) $abono['recibo'], 'Reversión de ' . $recibo['descripcion'], $recibo['valor']);
            }

            $this->recordAbonoVoucher($voucher, $fechaReversion, true);

            // The AMS payment is reversed last: if AMS refuses, nothing changed here.
            $this->reverseAmsPayment($pagoAms);
            $this->con->commit();
        } catch (Throwable $e) {
            $this->con->rollback();

            throw $e;
        }

        \insertAuditoria('teso_auditoria', 'teso_funciones_id', 3, 'Reversar', $consecutivo);

        return $consecutivo;
    }

    /**
     * The AMS payment behind an abono. Abonos saved before the abono fix by
     * the v0.2 screen kept their own number and left `cierre` empty; their
     * receipt carries the AMS payment consecutive as `id_recaudo`. Every other
     * abono shares its number with its AMS payment.
     *
     * @param array<string, mixed> $abono a tesoabono row
     */
    public function amsPaymentOf(array $abono): int
    {
        if ((int) $abono['cierre'] === 0 && (int) $abono['recibo'] > 0) {
            $recibo = (int) $abono['recibo'];
            $result = mysqli_query($this->con, "SELECT id_recaudo FROM tesoreciboscaja WHERE id_recibos = $recibo");
            $row = $result ? $result->fetch_assoc() : null;

            if (empty($row['id_recaudo'])) {
                throw new Exception("No se encontró el recibo de caja $recibo del abono {$abono['id_abono']}.");
            }

            return (int) $row['id_recaudo'];
        }

        return (int) $abono['id_abono'];
    }

    /**
     * The AMS property-tax client.
     */
    private function ams(): PropertyTax
    {
        if ($this->ams === null) {
            $this->ams = new PropertyTax();
        }

        return $this->ams;
    }

    /**
     * Records an abono (installment payment) against the AMS Agreement backing
     * this acuerdo. $acuerdo['id'] is the financiero idacuerdo (= Agreement
     * consecutive); $acuerdo['cuotas'] is the payment schedule and
     * $acuerdo['abono'] what earlier abonos already paid, both as the abono
     * screen loads them.
     *
     * AMS records the money collected, $abonoTotal, the way the DFU migration
     * recorded legacy abonos: it is applied to the cuotas in order, each up to
     * what is still owed on it.
     *
     * @param array<string, mixed> $acuerdo
     *
     * @return array{liquidacion: int, concepto: string}
     */
    private function recordAmsPayment(array $acuerdo, float $abonoTotal): array
    {
        if ($abonoTotal <= 0) {
            throw new Exception('El valor del abono debe ser mayor a cero.');
        }

        $pagado = (float) ($acuerdo['abono'] ?? 0);
        $acumulado = 0.0;
        $installments = [];
        $running = 0.0;

        foreach ($acuerdo['cuotas'] ?? [] as $cuota) {
            $valor = (float) $cuota['valor'];
            $saldo = max(0.0, min($valor, $acumulado + $valor - $pagado));
            $acumulado += $valor;

            if ($saldo <= 0 || $running >= $abonoTotal) {
                continue;
            }

            $amount = round(min($saldo, $abonoTotal - $running), 2);
            $installments[] = ['number' => (int) $cuota['cuota'], 'amount' => $amount];
            $running += $amount;
        }

        if (empty($installments)) {
            throw new Exception('No hay cuotas pendientes para aplicar el abono.');
        }

        if (round($running, 2) < round($abonoTotal, 2)) {
            throw new Exception("El abono ({$abonoTotal}) supera lo que se debe en las cuotas del acuerdo ({$running}).");
        }

        $payment = $this->ams()->recordAgreementPayment((int) $acuerdo['id'], $installments);

        if (! isset($payment['consecutive'])) {
            throw new Exception('AMS no devolvió un consecutivo válido para el pago del acuerdo.');
        }

        return [
            'liquidacion' => (int) $payment['consecutive'],
            'concepto' => $acuerdo['concepto'],
        ];
    }

    /**
     * Reverses one AMS AgreementPayment. A payment AMS does not know (a legacy
     * abono the DFU migration could not apply to any installment) has nothing
     * to reverse there.
     */
    private function reverseAmsPayment(int $pago): void
    {
        try {
            $this->ams()->reverseAgreementPayment($pago);
        } catch (ApiException $e) {
            if ($e->statusCode !== 404) {
                throw $e;
            }
        }
    }

    /**
     * Builds the receipt's accounting, budget and receipt-detail lines with the
     * shared predial rules. Nothing is written, so this runs before the abono
     * is recorded anywhere and can still refuse it.
     *
     * @param array<int, array<string, mixed>> $vigencias the fiscal years the abono settles
     *
     * @return array<string, mixed>
     */
    private function buildCashEntries(string $cedulaCatastral, string $cuenta, array $vigencias): array
    {
        $resumen = [];

        foreach ($vigencias as $d) {
            $ambiental = (float) ($d['ambiental'] ?? 0);
            $resumen[] = [
                'vigencia' => (int) $d['vigencia'],
                'predial' => (float) ($d['predial'] ?? 0),
                'predial_descuento' => (float) ($d['predial_descuento'] ?? 0),
                'predial_intereses' => (float) ($d['predial_intereses'] ?? 0),
                'ambiental' => $ambiental,
                'ambiental_intereses' => (float) ($d['ambiental_intereses'] ?? 0),
                // The agreement stores amounts, not the statute: a year charged the environmental surcharge if it carries one.
                'ambiental_cobrado' => $ambiental > 0,
                'bomberil' => (float) ($d['bomberil'] ?? 0),
                'bomberil_intereses' => (float) ($d['bomberil_intereses'] ?? 0),
                'alumbrado' => (float) ($d['alumbrado'] ?? 0),
                'cargo_administrativo' => 0.0,
                'total_liquidacion' => (float) $d['total_liquidacion'],
            ];
        }

        $asientos = CashReceiptAccounting::buildEntries($this->con, $cedulaCatastral, $resumen, $cuenta, (int) date('Y'));
        CashReceiptAccounting::assertBalanced($asientos['lineas']);

        return $asientos;
    }

    /**
     * @param array<int, array<string, mixed>> $vigencias
     */
    private function insertAbonoDetail(int $consecutivo, string $codCatastral, array $vigencias, int $idAcuerdo): void
    {
        foreach ($vigencias as $det) {
            $sql = "INSERT INTO tesoabono_det(id_abono, vigencia, codcatastral, valor, estado, tipomovimiento)
                VALUES ($consecutivo, '$det[vigencia]', '$codCatastral', $det[total_liquidacion], 'S', '201')";
            mysqli_query($this->con, $sql);

            // The agreement's fiscal year is now paid.
            $sql = "UPDATE tesoacuerdopredial_det SET estado = 'P' WHERE vigencia = '$det[vigencia]' AND idacuerdo = $idAcuerdo";
            mysqli_query($this->con, $sql);
        }
    }

    private function lastAbonoNumber(): int
    {
        $result = mysqli_query($this->con, 'SELECT MAX(id_abono) AS id FROM tesoabono');
        $row = $result ? $result->fetch_assoc() : null;

        return (int) ($row['id'] ?? 0);
    }

    /**
     * An active abono (movement 201) with its agreement's year and cadastral
     * code and its active detail rows.
     *
     * @return array<string, mixed>
     */
    private function findAbono(int $idAbono): array
    {
        $sql = "SELECT a.id_abono, a.idacuerdo, a.tercero, a.valortotal, a.cierre, a.recaudado, a.cuentabanco, a.recibo,
                ac.vigencia, ac.codcatastral
            FROM tesoabono a
            INNER JOIN tesoacuerdopredial ac ON a.idacuerdo = ac.idacuerdo
            WHERE a.tipomovimiento = '201' AND a.estado = 'S' AND a.id_abono = $idAbono";
        $result = mysqli_query($this->con, $sql);
        $abono = ($result ? $result->fetch_assoc() : null) ?: [];

        $sql = "SELECT * FROM tesoabono_det WHERE tipomovimiento = '201' AND estado = 'S' AND id_abono = $idAbono";
        $result = mysqli_query($this->con, $sql);
        $abono['detalle'] = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

        return $abono;
    }

    /**
     * @return array<string, mixed> cuentapuente and cuentacaja of tesoparametros
     */
    private function treasuryAccounts(): array
    {
        $result = mysqli_query($this->con, 'SELECT cuentapuente, cuentacaja FROM tesoparametros');

        return ($result ? $result->fetch_assoc() : null) ?: [];
    }

    private function insertReceipt(int $idAbono, int $idRecaudo, string $concepto, string $cuenta, float $total, string $recaudado): int
    {
        $anio = date('Y');
        $usuario = $_SESSION['nickusu'] ?? '';
        $sql = "INSERT INTO tesoreciboscaja (id_comp, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado,
                tipo, descripcion, usuario, tipo_mov)
            VALUES (0, NOW(), '$anio', '$idRecaudo', '$recaudado', '', '$cuenta', '$total', 'S', 1, '$concepto', '$usuario', '101')";
        mysqli_query($this->con, $sql);
        $idRecibo = mysqli_insert_id($this->con);

        $sql = "UPDATE tesoabono SET recibo = $idRecibo WHERE id_abono = $idAbono AND tipomovimiento = '201'";
        mysqli_query($this->con, $sql);

        return $idRecibo;
    }

    /**
     * @return array{descripcion: string, valor: string}
     */
    private function annulReceipt(int $idRecibo): array
    {
        mysqli_query($this->con, "UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = $idRecibo");
        $result = mysqli_query($this->con, "SELECT descripcion, valor FROM tesoreciboscaja WHERE id_recibos = $idRecibo");

        return ($result ? $result->fetch_assoc() : null) ?: ['descripcion' => '', 'valor' => '0'];
    }

    /**
     * Writes the receipt's comprobante (type 5), budget and receipt-detail
     * lines built by buildCashEntries().
     *
     * @param array<string, mixed> $asientos
     */
    private function recordReceiptVoucher(int $idRecibo, string $concepto, float $total, string $tercero, array $asientos): void
    {
        $vigencia = date('Y');
        $tipoComp = CashReceiptAccounting::VOUCHER_TYPE;
        $sql = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
            VALUES ($idRecibo, $tipoComp, NOW(), '$concepto', 0, '$total', '$total', 0, 1)";
        mysqli_query($this->con, $sql);

        foreach ($asientos['lineas'] as $linea) {
            $this->insertReceiptVoucherLine($idRecibo, $linea['cuenta'], $tercero, $linea['detalle'], $linea['debito'], $linea['credito'], $vigencia);
        }

        foreach ($asientos['presupuesto'] as $linea) {
            $sql = "INSERT INTO pptorecibocajappto (cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio,
                    seccion_presupuestal, medio_pago, vigencia_gasto)
                VALUES ('$linea[cuenta]', $idRecibo, '$linea[valor]', '$linea[vigencia]', 'N', '$linea[ingreso]', '$linea[fuente]',
                    '', '16', 'CSF', '1')";
            mysqli_query($this->con, $sql);
        }

        foreach ($asientos['recibo_det'] as $d) {
            $sql = "INSERT INTO tesoreciboscaja_det (id_recibos, ingreso, valor, estado)
                VALUES ($idRecibo, '$d[codigo]', '$d[valor]', 'S')";
            mysqli_query($this->con, $sql);
        }
    }

    /**
     * Reverses a receipt's comprobante by mirroring the lines it actually
     * booked, so the receipt is undone exactly whatever rules or amounts
     * produced it, and drops its budget lines.
     *
     * @param string|float $total
     */
    private function reverseReceiptVoucher(int $idRecibo, string $concepto, $total): void
    {
        $vigencia = date('Y');
        $tipoComp = CashReceiptAccounting::VOUCHER_TYPE;
        $sql = "SELECT cuenta, tercero, detalle, valdebito, valcredito FROM comprobante_det
            WHERE id_comp = '$tipoComp $idRecibo' AND estado = '1' ORDER BY id_det ASC";
        $result = mysqli_query($this->con, $sql);
        $lineas = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

        $sql = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
            VALUES ($idRecibo, $tipoComp, NOW(), '$concepto', 0, '$total', '$total', 0, 1)";
        mysqli_query($this->con, $sql);

        foreach ($lineas as $linea) {
            $this->insertReceiptVoucherLine(
                $idRecibo,
                $linea['cuenta'],
                $linea['tercero'],
                $linea['detalle'],
                $linea['valcredito'],
                $linea['valdebito'],
                $vigencia
            );
        }

        mysqli_query($this->con, "DELETE FROM pptorecibocajappto WHERE idrecibo = $idRecibo");
    }

    /**
     * @param string|float $debito
     * @param string|float $credito
     */
    private function insertReceiptVoucherLine(
        int $idRecibo,
        string $cuenta,
        string $tercero,
        string $detalle,
        $debito,
        $credito,
        string $vigencia
    ): void {
        $tercero = mysqli_real_escape_string($this->con, $tercero);
        $detalle = mysqli_real_escape_string($this->con, $detalle);
        $tipoComp = CashReceiptAccounting::VOUCHER_TYPE;
        $centroCosto = CashReceiptAccounting::COST_CENTER;
        $sql = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado,
                vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('$tipoComp $idRecibo', '$cuenta', '$tercero', '$centroCosto', '$detalle', '', '$debito', '$credito', '1',
                '$vigencia', $tipoComp, $idRecibo, 0, 0, '')";
        mysqli_query($this->con, $sql);
    }

    /**
     * The abono's own comprobante (type 34): the money collected enters the
     * bank or cash account against the bridge account. A reversal (type 2034)
     * voids the original and books the opposite lines.
     *
     * @param array<string, mixed> $voucher
     */
    private function recordAbonoVoucher(array $voucher, string $fecha, bool $isReversal = false): void
    {
        $numerotipo = $voucher['id'];

        if ($isReversal) {
            $sql = "UPDATE comprobante_cab SET estado = 0
                WHERE tipo_comp = '$voucher[tipo_comp_abono]' AND numerotipo = '$voucher[id]'";
            mysqli_query($this->con, $sql);
            $numerotipo = $voucher['numerotipo'];
        }

        $estado = self::VOUCHER_STATE;
        $diferencia = self::VOUCHER_DIFFERENCE;
        $sql = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado)
            VALUES ('$numerotipo', '$voucher[tipo_comp]', '$fecha', '$voucher[concepto]', '$voucher[abono]', '$voucher[abono]',
                '$voucher[abono]', '$diferencia', '$estado')";
        mysqli_query($this->con, $sql);

        $this->insertAbonoVoucherLine($voucher, true, $numerotipo, $isReversal);
        $this->insertAbonoVoucherLine($voucher, false, $numerotipo, $isReversal);
    }

    /**
     * @param array<string, mixed> $voucher
     * @param int|string $numerotipo
     */
    private function insertAbonoVoucherLine(array $voucher, bool $isDebitLine, $numerotipo, bool $isReversal): void
    {
        $cuenta = $isDebitLine ? $voucher['cuenta'] : $voucher['cuenta_puente'];
        $debitSide = $isDebitLine !== $isReversal;
        $debito = $debitSide ? $voucher['abono'] : 0;
        $credito = $debitSide ? 0 : $voucher['abono'];
        $estado = self::VOUCHER_STATE;
        $centroCosto = self::COST_CENTER;
        $sql = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado,
                vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('$voucher[str_tipo_comp]', '$cuenta', '$voucher[tercero]', '$centroCosto', '$voucher[concepto]', '', '$debito',
                '$credito', '$estado', '$voucher[vigencia]', '$voucher[tipo_comp]', '$numerotipo', 0, 0, '')";
        mysqli_query($this->con, $sql);
    }
}

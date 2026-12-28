<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\Egreso\ChequesEgreso;
use Modules\Tesoreria\Egreso\EgresoRecorder;
use Modules\Tesoreria\Egreso\InvalidEgreso;
use Modules\Tesoreria\Egreso\NuevoEgreso;
use Modules\Tesoreria\Egreso\PagoOrden;
use mysqli;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Lo que guardan crear, reversar, anular y editar un egreso; cada regla y cada
 * error corregido tiene su prueba.
 */
final class EgresoRecorderTest extends TestCase
{
    use DisbursementTables;

    public function test_it_saves_the_disbursement_the_order_paid_the_budget_the_voucher_and_the_audit(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov) VALUES (7, 99, '2025-01-01', '2025', 'S', '201')");

        $number = $this->create($con);

        $this->assertSame(8, $number);
        $this->assertSame(
            [['8', '1', '50', '2026-03-10', '2026', '1000', '60', '940', 'PAGO HONORARIOS FEBRERO', '111006', '77', '900', '678', 'S', 'transferencia', '', '201', 'jdoe']],
            $this->rows($con, 'SELECT * FROM tesoegresos WHERE id_egreso = 8'),
        );
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesoordenpago WHERE id_orden = 50'));
        $this->assertSame([['S'], ['S']], $this->rows($con, 'SELECT pasa_ppto FROM tesoordenpago_retenciones'));
        $this->assertSame([['77', '8', 'S', '']], $this->rows($con, 'SELECT * FROM tesoegresos_cheque'));
        // Lo que paga de cada rubro, con el año del egreso; la línea anulada no se paga.
        $this->assertSame([['1', '600.00', '36.00', '564.00'], ['2', '400.00', '24.00', '376.00'], ['3', '0.00', '0.00', '0.00']], $this->rows($con, 'SELECT id_orden_det, valor_bruto, valor_retencion, valor_neto FROM tesoegresos_det WHERE id_egreso = 8 AND id_orden = 50 ORDER BY 1'));
        $this->assertSame([['1', '1', '24.00'], ['1', '2', '12.00'], ['2', '1', '16.00'], ['2', '2', '8.00']], $this->rows($con, 'SELECT id_orden_det, id_retencion, valor FROM tesoegresos_retenciones ORDER BY 1, 2'));
        $this->assertSame(
            [['2.1.01', '8', '600', '2026'], ['2.1.02', '8', '400', '2026']],
            $this->rows($con, 'SELECT cuenta, idrecibo, valor, vigencia FROM pptorecibopagoppto ORDER BY id'),
        );
        // Each line of a withholding not for third parties, joined to its own budget line, under the order's year.
        $this->assertSame(
            [['1.1.01', '8', '20', '2026', 'egreso', '1.2.1', 'C1', '16', 'CSF', '1'], ['1.1.02', '8', '20', '2026', 'egreso', '1.2.1', '', '16', 'CSF', '1']],
            $this->rows($con, 'SELECT cuenta, idrecibo, valor, vigencia, tipo, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto FROM pptoretencionpago ORDER BY id'),
        );
        $this->assertSame(
            [['1', '8', '6', '2026-03-10', 'PAGO HONORARIOS FEBRERO', '940', '940', '1']],
            $this->rows($con, 'SELECT id_comp, numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp <> 102'),
        );
        $this->assertSame([
            ['2401', '02', 'Pago HONORARIOS', '', '564', '0'],
            ['111006', '02', 'Pago Banco HONORARIOS', '77', '0', '564'],
            ['2402', '03', 'Pago MATERIALES', '', '376', '0'],
            ['111006', '03', 'Pago Banco MATERIALES', '77', '0', '376'],
        ], $this->rows($con, 'SELECT cuenta, centrocosto, detalle, cheque, valdebito, valcredito FROM comprobante_det WHERE tipo_comp <> 102 ORDER BY id_det'));
        $this->assertSame([['16', 'Crear', 'jdoe', 'Jane Doe', '8']], $this->rows($con, 'SELECT teso_funciones_id, accion, cedula, usuario, consecutivo FROM teso_auditoria'));
        $this->assertSame([['4', '77', 'crear', 'Egresos ccpet', '8']], $this->rows($con, 'SELECT modulo_id, opcion_id, accion, nombre_funcion, consecutivo FROM auditoria'));
    }

    public function test_an_order_with_a_badly_parametrized_withholding_is_not_paid(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("UPDATE tesoretenciones_det SET porcentaje = 40 WHERE codigo = '01'");

        try {
            $this->create($con);
            $this->fail('Se pagó una orden con una retención incompleta.');
        } catch (InvalidEgreso $e) {
            $this->assertStringContainsString('La retención 01 - ICA está mal parametrizada', $e->getMessage());
            $this->assertStringContainsString('Los porcentajes suman 80 y deben sumar 100.', $e->getMessage());
        }

        $this->assertSame([['0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesoegresos), (SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp <> 102), (SELECT COUNT(*) FROM pptoretencionpago)'));
    }

    public function test_the_budget_withholdings_add_up_to_the_withholding(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("UPDATE tesoordenpago_retenciones SET valor = 41 WHERE id_retencion = '1'");
        $con->query('UPDATE tesoordenpago SET valorretenciones = 61 WHERE id_orden = 50');

        $this->create($con);

        $this->assertSame([['21'], ['20']], $this->rows($con, 'SELECT valor FROM pptoretencionpago ORDER BY id'));
    }

    public function test_a_cheque_uses_the_cheque_and_the_chequebook_and_a_transfer_does_not(): void
    {
        $con = $this->disbursementDatabase();

        $this->create($con);
        $this->assertSame([['8'], ['3']], $this->rows($con, 'SELECT consecutivo FROM tesochequeras ORDER BY idchequera'));

        $con->query("UPDATE tesoegresos SET estado = 'N'");
        $con->query("UPDATE tesoordenpago SET estado = 'S'");
        $number = $this->create($con, ['tipo_pago' => 'cheque', 'cuenta_bancaria' => '123-45', 'documento' => '9']);

        $this->assertSame([['9'], ['3']], $this->rows($con, 'SELECT consecutivo FROM tesochequeras ORDER BY idchequera'));
        $this->assertSame([['10', 'S', '', ''], ['9', 'P', 'EGRESO', (string) $number]], $this->rows($con, 'SELECT cheque, estado, destino, idcomp FROM tesocheques ORDER BY cheque'));
        $this->assertSame([['111005', '9', '123-45', 'cheque']], $this->rows($con, "SELECT banco, cheque, cuentabanco, pago FROM tesoegresos WHERE id_egreso = {$number}"));
        $this->assertSame([['9'], ['9']], $this->rows($con, "SELECT cheque FROM comprobante_det WHERE tipo_comp <> 102 AND numerotipo = {$number} AND valcredito > 0"));
    }

    public function test_cash_credits_the_treasury_cash_account(): void
    {
        $con = $this->disbursementDatabase();

        $number = $this->create($con, ['tipo_pago' => 'caja', 'cuenta_bancaria' => '', 'documento' => '']);

        $this->assertSame([['110501', '', '', 'caja']], $this->rows($con, "SELECT banco, cheque, cuentabanco, pago FROM tesoegresos WHERE id_egreso = {$number}"));
        $this->assertSame([['110501'], ['110501']], $this->rows($con, 'SELECT cuenta FROM comprobante_det WHERE tipo_comp <> 102 AND valcredito > 0'));
    }

    public function test_an_order_without_the_financial_system_is_paid_through_a_medium(): void
    {
        $con = $this->disbursementDatabase();

        $this->assertRefused($con, ['orden' => '51'], EgresoRecorder::MEDIUM_REQUIRED);
        $this->assertRefused($con, ['tipo_pago' => 'medio', 'medio' => '1'], EgresoRecorder::MEDIUM_NOT_ALLOWED);
        $this->assertRefused($con, ['orden' => '51', 'tipo_pago' => 'medio', 'medio' => '2'], EgresoRecorder::MEDIUM_NOT_FOUND);

        $number = $this->create($con, ['orden' => '51', 'tipo_pago' => 'medio', 'medio' => '1', 'cuenta_bancaria' => '', 'documento' => '']);

        $this->assertSame([['199001', '', '', '', '1']], $this->rows($con, "SELECT banco, cheque, cuentabanco, pago, tipo_propa FROM tesoegresos WHERE id_egreso = {$number}"));
        $this->assertSame([['2403', '300', '0'], ['199001', '0', '300']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp <> 102 ORDER BY id_det'));
    }

    public function test_an_order_with_an_active_disbursement_is_refused_but_one_whose_disbursement_was_annulled_is_not(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov) VALUES (1, 50, '2026-03-01', '2026', 'S', '201')");

        $this->assertRefused($con, [], PagoOrden::NO_BALANCE, saved: 1);

        $con->query("UPDATE tesoegresos SET estado = 'N'");
        $this->assertSame(2, $this->create($con));
    }

    public function test_orders_that_cannot_be_paid_are_refused(): void
    {
        $con = $this->disbursementDatabase();

        $this->assertRefused($con, ['orden' => '52'], EgresoRecorder::ORDER_NOT_AVAILABLE);
        $this->assertRefused($con, ['cuenta_bancaria' => '999'], EgresoRecorder::BANK_NOT_FOUND);
        $this->assertRefused($con, ['tipo_pago' => 'cheque', 'cuenta_bancaria' => '678'], EgresoRecorder::BANK_NOT_FOUND);

        $con->query("DELETE FROM tesoordenpago_cuenta WHERE cuenta_cred = '2402'");
        $this->assertRefused($con, [], 'La obligación no tiene cuenta contable para el rubro 2.1.02.');
    }

    public function test_tenants_that_book_withholdings_on_the_disbursement_are_refused(): void
    {
        $con = $this->disbursementDatabase('2');

        $this->assertRefused($con, [], EgresoRecorder::WITHHOLDINGS_ON_DISBURSEMENT);
    }

    public function test_a_locked_date_leaves_nothing_written(): void
    {
        $con = $this->disbursementDatabase();

        try {
            $con->query("UPDATE tesoordenpago SET fecha = '2025-12-01'");
            $this->create($con, ['fecha' => '2025-12-31']);
            $this->fail('A locked date was saved.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['0'], ['0'], ['0'], ['S']], $this->rows($con, "SELECT COUNT(*) FROM tesoegresos UNION ALL SELECT COUNT(*) FROM pptorecibopagoppto UNION ALL SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp <> 102 UNION ALL SELECT estado FROM tesoordenpago WHERE id_orden = 50"));
    }

    public function test_reversing_records_the_401_row_frees_the_order_and_swaps_the_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        $con->query("INSERT INTO pptoretencionpago (cuenta, idrecibo, valor, vigencia, tipo) VALUES ('1.9', {$number}, 5, '2026', 'ingreso')");

        $this->recorder($con)->reverse($number, '2026-04-01', 'PAGO DOBLE AL BENEFICIARIO', $this->guard($con), $this->audit());

        $this->assertSame(
            [['201', 'R', '2026-03-10'], ['401', 'R', '2026-04-01']],
            $this->rows($con, 'SELECT tipo_mov, estado, fecha FROM tesoegresos ORDER BY tipo_mov'),
        );
        $this->assertSame([['PAGO DOBLE AL BENEFICIARIO', '2026', 'jdoe']], $this->rows($con, "SELECT concepto, vigencia, user FROM tesoegresos WHERE tipo_mov = '401'"));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoordenpago WHERE id_orden = 50'));
        // Only its own budget withholdings: another document's row with the same number stays.
        $this->assertSame([['ingreso']], $this->rows($con, 'SELECT tipo FROM pptoretencionpago'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM pptorecibopagoppto'));
        $this->assertSame([['6', '1'], ['2006', '1']], $this->rows($con, 'SELECT tipo_comp, estado FROM comprobante_cab WHERE tipo_comp <> 102 ORDER BY tipo_comp'));
        $this->assertSame([['940', '940']], $this->rows($con, 'SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = 2006'));
        $this->assertSame([['Crear'], ['Reversar']], $this->rows($con, 'SELECT accion FROM teso_auditoria ORDER BY id'));
    }

    public function test_a_reversal_needs_a_date_on_or_after_the_disbursement_and_a_description_of_more_than_12_characters(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);

        foreach ([['2026-03-09', 'DESCRIPCION LARGA', EgresoRecorder::REVERSAL_BEFORE], ['2026-03-10', 'DOCE LETRAS ', EgresoRecorder::SHORT_DESCRIPTION]] as [$date, $description, $message]) {
            try {
                $this->recorder($con)->reverse($number, $date, $description, $this->guard($con), $this->audit());
                $this->fail('The reversal was saved.');
            } catch (InvalidEgreso $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->recorder($con)->reverse($number, '2026-03-10', 'DESCRIPCION LARGA', $this->guard($con), $this->audit());

        $this->expectExceptionMessage(EgresoRecorder::NOT_ACTIVE);
        $this->recorder($con)->reverse($number, '2026-03-10', 'DESCRIPCION LARGA', $this->guard($con), $this->audit());
    }

    public function test_annulling_annuls_the_movement_201_and_the_voucher_and_frees_the_order(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);

        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoegresos'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoordenpago WHERE id_orden = 50'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE tipo_comp <> 102'));
        $this->assertSame([['16', 'Anular']], $this->rows($con, "SELECT teso_funciones_id, accion FROM teso_auditoria WHERE accion = 'Anular'"));

        $this->expectExceptionMessage(EgresoRecorder::NOT_ACTIVE);
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
    }

    public function test_a_disbursement_of_a_locked_date_is_not_annulled(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        $con->query("UPDATE dominios SET valor_final = '2026-06-01'");

        $this->expectExceptionMessage(EgresoRecorder::LOCKED);
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
    }

    public function test_editing_changes_the_date_within_the_year_and_the_concept_with_the_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);

        $this->recorder($con)->update($number, '2026-03-20', 'PAGO HONORARIOS MARZO', $this->guard($con), $this->audit());

        $this->assertSame([['2026-03-20', 'PAGO HONORARIOS MARZO']], $this->rows($con, 'SELECT fecha, concepto FROM tesoegresos'));
        $this->assertSame([['2026-03-20', 'PAGO HONORARIOS MARZO']], $this->rows($con, 'SELECT fecha, concepto FROM comprobante_cab WHERE tipo_comp <> 102'));
        $this->assertSame([['Editar']], $this->rows($con, "SELECT accion FROM teso_auditoria WHERE accion = 'Editar'"));

        $this->expectExceptionMessage(EgresoRecorder::OTHER_YEAR);
        $this->recorder($con)->update($number, '2027-01-02', 'PAGO', $this->guard($con), $this->audit());
    }

    public function test_partial_payments_add_up_to_the_order_and_only_the_last_one_leaves_it_paid(): void
    {
        $con = $this->disbursementDatabase();

        $this->pay($con, 333, 0, 1000);
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoordenpago WHERE id_orden = 50'));
        $this->pay($con, 100.55, 111.11, 667, ['documento' => '78']);
        $this->create($con, ['saldo' => '455.34', 'documento' => '79']);

        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesoordenpago WHERE id_orden = 50'));
        $this->assertSame([['1000', '60', '940']], $this->rows($con, 'SELECT ROUND(SUM(valortotal), 2), ROUND(SUM(retenciones), 2), ROUND(SUM(valorpago), 2) FROM tesoegresos'));
        // Cada cuenta por pagar queda en cero: el neto de su rubro.
        $this->assertSame([['2401', '564'], ['2402', '376']], $this->rows($con, 'SELECT cuenta, ROUND(SUM(valdebito), 2) FROM comprobante_det WHERE tipo_comp <> 102 AND valdebito > 0 GROUP BY cuenta ORDER BY cuenta'));
        // El comprobante de cada uno sale por lo que se pagó.
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoegresos e JOIN comprobante_cab c ON c.numerotipo = e.id_egreso AND c.tipo_comp = 6 WHERE ABS(c.total_credito - e.valorpago) > 0.001'));
        $this->assertSame([['1', '40.00'], ['2', '20.00']], $this->rows($con, 'SELECT id_retencion, SUM(valor) FROM tesoegresos_retenciones GROUP BY 1 ORDER BY 1'));
        // La retención propia llega al presupuesto por partes y suma lo mismo.
        $this->assertSame([['1.1.01', '1.1.02', '40']], $this->rows($con, 'SELECT MIN(cuenta), MAX(cuenta), SUM(valor) FROM pptoretencionpago'));
        $this->assertSame([['600', '400']], $this->rows($con, "SELECT ROUND(SUM(IF(cuenta = '2.1.01', valor, 0)), 2), ROUND(SUM(IF(cuenta = '2.1.02', valor, 0)), 2) FROM pptorecibopagoppto"));
    }

    public function test_it_does_not_pay_more_than_the_balance_nor_nothing(): void
    {
        $con = $this->disbursementDatabase();
        $this->pay($con, 500, 0, 1000);

        foreach ([
            [100.01, 0, 'Del rubro 2.1.01 solo quedan $100.00 por pagar.'],
            [0, 0, PagoOrden::NOTHING_TO_PAY],
            [-1, 10, 'El valor del rubro 2.1.01 no puede ser negativo.'],
        ] as [$first, $second, $message]) {
            $this->assertRefused($con, ['rubros' => (string) json_encode([['linea' => 1, 'valor' => $first], ['linea' => 2, 'valor' => $second]]), 'saldo' => '500'], $message, saved: 1);
        }
        $this->assertRefused($con, ['rubros' => '[{"linea":4,"valor":10}]', 'saldo' => '500'], 'Un rubro que va a pagar no es de la obligación 50.', saved: 1);
    }

    public function test_a_screen_with_an_old_balance_is_refused(): void
    {
        $con = $this->disbursementDatabase();
        $this->pay($con, 100, 0, 1000);

        // El mismo formulario enviado dos veces, o el de otra persona que lo abrió antes.
        $this->assertRefused($con, ['rubros' => '[{"linea":1,"valor":100}]', 'saldo' => '1000'], EgresoRecorder::BALANCE_CHANGED, saved: 1);
    }

    public function test_whoever_pays_waits_for_the_other_payment_of_the_same_order(): void
    {
        $con = $this->disbursementDatabase();
        $other = $this->throwawayConnection();
        $other->beginTransaction();
        $other->select('SELECT 1 FROM tesoordenpago WHERE id_orden = 50 FOR UPDATE');
        $con->query('SET SESSION innodb_lock_wait_timeout = 1');

        try {
            $this->create($con);
            $this->fail('No esperó el bloqueo de la obligación.');
        } catch (Throwable $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        }
        $other->rollBack();

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoegresos'));
        $this->assertSame(1, $this->create($con));
    }

    public function test_an_order_that_does_not_add_up_is_not_paid(): void
    {
        $con = $this->disbursementDatabase();
        $con->query('UPDATE tesoordenpago SET valorretenciones = 100 WHERE id_orden = 50');
        $this->assertRefused($con, [], 'La obligación 50 no cuadra: dice que retiene $100.00 y sus retenciones suman $60.00. Corríjala antes de pagarla.');

        $con->query('UPDATE tesoordenpago SET valorretenciones = 60, valorpagar = 1200 WHERE id_orden = 50');
        $this->assertRefused($con, ['saldo' => '1200'], 'La obligación 50 no cuadra: vale $1,200.00 y sus rubros suman $1,000.00. Corríjala antes de pagarla.');
    }

    public function test_the_date_is_not_before_the_order_nor_out_of_order_when_the_entity_asks_for_it(): void
    {
        $con = $this->disbursementDatabase();
        $this->assertRefused($con, ['fecha' => '2026-01-31'], 'La fecha no puede ser anterior a la de la obligación (01/02/2026).');

        $this->pay($con, 100, 0, 1000);
        $this->pay($con, 100, 0, 900, ['fecha' => '2026-03-01']);
        $con->query("UPDATE configbasica SET restriccion_fechas = 'S'");

        $this->expectException(InvalidEgreso::class);
        $this->expectExceptionMessage('egreso 1');
        $this->pay($con, 100, 0, 800, ['fecha' => '2026-03-02']);
    }

    public function test_a_transfer_only_leaves_from_the_accounts_of_the_sources(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO teso_banco_fuente (banco, fuente) VALUES ('111005', '1.2.1')");

        $this->assertRefused($con, [], EgresoRecorder::BANK_NOT_FOUND);
    }

    public function test_a_cheque_pays_several_orders_of_one_beneficiary_but_not_of_two(): void
    {
        $con = $this->disbursementDatabase();
        $cheque = ['tipo_pago' => 'cheque', 'cuenta_bancaria' => '123-45', 'documento' => '9'];
        $first = $this->pay($con, 100, 0, 1000, $cheque);
        $second = $this->pay($con, 100, 0, 900, $cheque);
        $this->assertSame([['9']], $this->rows($con, 'SELECT consecutivo FROM tesochequeras WHERE idchequera = 1'));

        // Al anular uno, el cheque sigue pagando el otro.
        $this->recorder($con)->annul($first, $this->guard($con), $this->audit(), isChequeReusable: true);
        $this->assertSame([['P', (string) $second]], $this->rows($con, "SELECT estado, idcomp FROM tesocheques WHERE cheque = '9'"));

        $con->query("UPDATE tesoordenpago SET tercero = '800' WHERE id_orden = 50");
        $this->assertRefused($con, [...$cheque, 'saldo' => '900'], sprintf(ChequesEgreso::CHEQUE_OF_ANOTHER, '9', $second), saved: 2);

        $con->query("UPDATE tesocheques SET estado = 'N' WHERE cheque = '10'");
        $this->assertRefused($con, [...$cheque, 'documento' => '10', 'saldo' => '900'], sprintf(ChequesEgreso::CHEQUE_NOT_AVAILABLE, '10'), saved: 2);
    }

    public function test_undoing_a_cheque_payment_annuls_the_cheque_or_makes_it_available(): void
    {
        $con = $this->disbursementDatabase();
        $cheque = ['tipo_pago' => 'cheque', 'cuenta_bancaria' => '123-45'];

        $this->recorder($con)->annul($this->create($con, [...$cheque, 'documento' => '9']), $this->guard($con), $this->audit(), isChequeReusable: true);
        $this->recorder($con)->reverse($this->create($con, [...$cheque, 'documento' => '10']), '2026-03-11', 'CHEQUE DETERIORADO', $this->guard($con), $this->audit());

        $this->assertSame([['10', 'N'], ['9', 'S']], $this->rows($con, 'SELECT cheque, estado FROM tesocheques ORDER BY cheque'));
        $this->assertSame([['9', 'N', 'ANULADO'], ['10', 'N', 'REVERSADO']], $this->rows($con, 'SELECT id_cheque, estado, motivo FROM tesoegresos_cheque ORDER BY id_egreso'));
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM pptoretencionpago), (SELECT COUNT(*) FROM pptorecibopagoppto)'));
    }

    public function test_annulling_one_of_several_payments_gives_back_only_its_part(): void
    {
        $con = $this->disbursementDatabase();
        $first = $this->pay($con, 600, 0, 1000);
        $this->create($con, ['saldo' => '400']);

        $this->recorder($con)->annul($first, $this->guard($con), $this->audit());

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoordenpago WHERE id_orden = 50'));
        $this->assertSame(600.0, $this->catalog()->availableOrders('honorarios')[0]['balance']);
        $this->create($con, ['saldo' => '600']);
        $this->assertSame([['1000', '60']], $this->rows($con, "SELECT SUM(valortotal), SUM(retenciones) FROM tesoegresos WHERE estado = 'S'"));
    }

    public function test_an_annulled_order_does_not_come_back_when_its_payment_is_annulled(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        $con->query("UPDATE tesoordenpago SET estado = 'N' WHERE id_orden = 50");

        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoordenpago WHERE id_orden = 50'));
    }

    public function test_a_payment_whose_commission_was_legalized_is_not_undone(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        $con->query("INSERT INTO teso_legalizacion (consecutivo, cod_obligacion, estado) VALUES (12, 50, 'S')");

        $this->expectExceptionMessage('No se puede deshacer el pago: la obligación tiene la legalización de comisión 12.');
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
    }

    public function test_every_action_audits_what_it_changed(): void
    {
        $con = $this->disbursementDatabase();
        $first = $this->pay($con, 100, 0, 1000);
        $this->recorder($con)->update($first, '2026-03-11', 'OTRO CONCEPTO', $this->guard($con), $this->audit());
        $this->recorder($con)->annul($first, $this->guard($con), $this->audit());
        $second = $this->create($con);
        $this->recorder($con)->reverse($second, '2026-04-01', 'PAGO DOBLE AL BENEFICIARIO', $this->guard($con), $this->audit());

        $details = array_column($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id'), 0);
        $this->assertCount(5, $details);
        foreach ([
            ['ANA PEREZ' => false, '1,000.00 → 900.00' => true, '2.1.01' => true, '94.00' => true],
            ['2026-03-10 → 2026-03-11' => true, 'PAGO HONORARIOS FEBRERO → OTRO CONCEPTO' => true, 'transferencia' => false],
            ['Activo → Anulado' => true, 'Queda con saldo por pagar de $1,000.00' => true],
            ['1,000.00 → 0.00' => true],
            ['Activo → Reversado' => true, 'PAGO DOBLE AL BENEFICIARIO' => true],
        ] as $index => $expected) {
            $text = json_encode(json_decode($details[$index]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            foreach ($expected as $fragment => $isThere) {
                $this->assertSame($isThere, str_contains($text, $fragment), "«{$fragment}» en {$text}");
            }
        }
    }

    public function test_the_preview_calculates_without_saving_and_says_what_is_wrong(): void
    {
        $con = $this->disbursementDatabase();
        $draft = NuevoEgreso::draft(['fecha' => '2026-03-10', 'orden' => '50', 'rubros' => '[{"linea":1,"valor":100}]']);

        $settled = $this->recorder($con)->preview($draft);
        $this->assertSame([100.0, 6.0, 94.0, 900.0, []], [$settled->paid->gross(), $settled->paid->withheld(), $settled->paid->net(), $settled->paid->remaining(), $settled->entries]);

        $settled = $this->recorder($con)->preview(NuevoEgreso::draft(['fecha' => '2026-03-10', 'orden' => '50', 'tipo_pago' => 'transferencia', 'cuenta_bancaria' => '999', 'documento' => '1']));
        $this->assertSame(EgresoRecorder::BANK_NOT_FOUND, $settled->refusal);
        $this->assertCount(4, $this->recorder($con)->preview($this->newDisbursement())->entries);
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoegresos'));
    }

    /**
     * @param  array<string, string>  $input
     */
    private function assertRefused(mysqli $con, array $input, string $message, int $saved = 0): void
    {
        try {
            $this->create($con, $input);
            $this->fail('The disbursement was saved.');
        } catch (InvalidEgreso $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([[(string) $saved]], $this->rows($con, 'SELECT COUNT(*) FROM tesoegresos'));
    }

    public function test_an_account_without_book_balance_does_not_pay(): void
    {
        $con = $this->disbursementDatabase();
        $con->query('UPDATE comprobante_det SET valdebito = 939.99 WHERE tipo_comp = 102');

        // La obligación 50 paga 940: la revisión lo dice y muestra el comprobante; guardar lo rechaza.
        $settled = $this->recorder($con)->preview($this->newDisbursement());
        $this->assertStringContainsString('La cuenta bancaria 678 (111006) no tiene saldo contable', $settled->refusal);
        $this->assertCount(4, $settled->entries);
        try {
            $this->create($con);
            $this->fail('Se pagó sin saldo.');
        } catch (InvalidEgreso $e) {
            $this->assertSame($settled->refusal, $e->getMessage());
        }
        $this->assertSame([['0', 'S']], $this->rows($con, "SELECT (SELECT COUNT(*) FROM tesoegresos), estado FROM tesoordenpago WHERE id_orden = 50 AND tipo_mov = '201'"));

        // Lo que sí alcanza se puede pagar por partes, y el siguiente ya ve lo que quedó.
        $this->pay($con, 600, 0, 1000);
        $this->expectExceptionMessage('no tiene saldo contable');
        $this->pay($con, 0, 400, 400);
    }

    public function test_an_order_without_the_financial_system_needs_no_bank_balance(): void
    {
        $con = $this->disbursementDatabase();
        $con->query('UPDATE comprobante_det SET valdebito = 0 WHERE tipo_comp = 102');

        $this->assertGreaterThan(0, $this->create($con, ['orden' => '51', 'tipo_pago' => 'medio', 'cuenta_bancaria' => '', 'documento' => '', 'medio' => '1']));
    }
}

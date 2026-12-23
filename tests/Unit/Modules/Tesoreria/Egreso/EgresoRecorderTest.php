<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\Egreso\EgresoRecorder;
use Modules\Tesoreria\Egreso\InvalidEgreso;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The recorder writes what teso-girarcheques-ccpet.php and the annulment of
 * teso-girarcheques-buscar.php wrote; each kept rule and each fixed bug has
 * its own test.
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
        // Every line of the order, the annulled one too, under the disbursement's year.
        $this->assertSame(
            [['2.1.01', '8', '600', '2026'], ['2.1.02', '8', '400', '2026'], ['2.1.03', '8', '999', '2026']],
            $this->rows($con, 'SELECT cuenta, idrecibo, valor, vigencia FROM pptorecibopagoppto ORDER BY id'),
        );
        // Each line of a withholding not for third parties, joined to its own budget line, under the order's year.
        $this->assertSame(
            [['1.1.01', '8', '20', '2026', 'egreso', '1.2.1', 'C1', '16', 'CSF', '1'], ['1.1.02', '8', '20', '2026', 'egreso', '1.2.1', '', '16', 'CSF', '1']],
            $this->rows($con, 'SELECT cuenta, idrecibo, valor, vigencia, tipo, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto FROM pptoretencionpago ORDER BY id'),
        );
        $this->assertSame(
            [['1', '8', '6', '2026-03-10', 'PAGO HONORARIOS FEBRERO', '940', '940', '1']],
            $this->rows($con, 'SELECT id_comp, numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab'),
        );
        $this->assertSame([
            ['2401', '02', 'Pago HONORARIOS', '', '564', '0'],
            ['111006', '02', 'Pago Banco HONORARIOS', '77', '0', '564'],
            ['2402', '03', 'Pago MATERIALES', '', '376', '0'],
            ['111006', '03', 'Pago Banco MATERIALES', '77', '0', '376'],
        ], $this->rows($con, 'SELECT cuenta, centrocosto, detalle, cheque, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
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

        $this->assertSame([['0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesoegresos), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM pptoretencionpago)'));
    }

    public function test_the_budget_withholdings_add_up_to_the_withholding(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("UPDATE tesoordenpago_retenciones SET valor = 41 WHERE id_retencion = '1'");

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
        $this->assertSame([['9'], ['9']], $this->rows($con, "SELECT cheque FROM comprobante_det WHERE numerotipo = {$number} AND valcredito > 0"));
    }

    public function test_cash_credits_the_treasury_cash_account(): void
    {
        $con = $this->disbursementDatabase();

        $number = $this->create($con, ['tipo_pago' => 'caja', 'cuenta_bancaria' => '', 'documento' => '']);

        $this->assertSame([['110501', '', '', 'caja']], $this->rows($con, "SELECT banco, cheque, cuentabanco, pago FROM tesoegresos WHERE id_egreso = {$number}"));
        $this->assertSame([['110501'], ['110501']], $this->rows($con, 'SELECT cuenta FROM comprobante_det WHERE valcredito > 0'));
    }

    public function test_an_order_without_the_financial_system_is_paid_through_a_medium(): void
    {
        $con = $this->disbursementDatabase();

        $this->assertRefused($con, ['orden' => '51'], EgresoRecorder::MEDIUM_REQUIRED);
        $this->assertRefused($con, ['tipo_pago' => 'medio', 'medio' => '1'], EgresoRecorder::MEDIUM_NOT_ALLOWED);
        $this->assertRefused($con, ['orden' => '51', 'tipo_pago' => 'medio', 'medio' => '2'], EgresoRecorder::MEDIUM_NOT_FOUND);

        $number = $this->create($con, ['orden' => '51', 'tipo_pago' => 'medio', 'medio' => '1', 'cuenta_bancaria' => '', 'documento' => '']);

        $this->assertSame([['199001', '', '', '', '1']], $this->rows($con, "SELECT banco, cheque, cuentabanco, pago, tipo_propa FROM tesoegresos WHERE id_egreso = {$number}"));
        $this->assertSame([['2403', '300', '0'], ['199001', '0', '300']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
    }

    public function test_an_order_with_an_active_disbursement_is_refused_but_one_whose_disbursement_was_annulled_is_not(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov) VALUES (1, 50, '2026-03-01', '2026', 'S', '201')");

        $this->assertRefused($con, [], EgresoRecorder::ALREADY_PAID, saved: 1);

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
        $this->assertRefused($con, [], 'La orden de pago no tiene cuenta contable para el rubro 2.1.02.');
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
            $this->create($con, ['fecha' => '2025-12-31']);
            $this->fail('A locked date was saved.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['0'], ['0'], ['0'], ['S']], $this->rows($con, "SELECT COUNT(*) FROM tesoegresos UNION ALL SELECT COUNT(*) FROM pptorecibopagoppto UNION ALL SELECT COUNT(*) FROM comprobante_cab UNION ALL SELECT estado FROM tesoordenpago WHERE id_orden = 50"));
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
        $this->assertSame([['3']], $this->rows($con, 'SELECT COUNT(*) FROM pptorecibopagoppto'));
        $this->assertSame([['6', '1'], ['2006', '1']], $this->rows($con, 'SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp'));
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
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab'));
        $this->assertSame([['16', 'Anular']], $this->rows($con, "SELECT teso_funciones_id, accion FROM teso_auditoria WHERE accion = 'Anular'"));

        $this->expectExceptionMessage(EgresoRecorder::NOT_ACTIVE);
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
    }

    public function test_a_disbursement_of_a_locked_date_is_not_annulled(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        $con->query("UPDATE dominios SET valor_final = '2026-06-01'");

        $this->assertFalse($this->recorder($con)->canChange('S', '2026-03-10', 'jdoe'));
        $this->expectExceptionMessage(EgresoRecorder::LOCKED);
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
    }

    public function test_editing_changes_the_date_within_the_year_and_the_concept_with_the_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);

        $this->recorder($con)->update($number, '2026-03-20', 'PAGO HONORARIOS MARZO', $this->guard($con), $this->audit());

        $this->assertSame([['2026-03-20', 'PAGO HONORARIOS MARZO']], $this->rows($con, 'SELECT fecha, concepto FROM tesoegresos'));
        $this->assertSame([['2026-03-20', 'PAGO HONORARIOS MARZO']], $this->rows($con, 'SELECT fecha, concepto FROM comprobante_cab'));
        $this->assertSame([['Editar']], $this->rows($con, "SELECT accion FROM teso_auditoria WHERE accion = 'Editar'"));

        $this->expectExceptionMessage(EgresoRecorder::OTHER_YEAR);
        $this->recorder($con)->update($number, '2027-01-02', 'PAGO', $this->guard($con), $this->audit());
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
}

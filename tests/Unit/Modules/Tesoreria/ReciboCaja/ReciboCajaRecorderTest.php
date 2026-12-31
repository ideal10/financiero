<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use App\Audit\AuditContext;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ReciboCaja\ReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaAvisoFecha;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRecorder;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\CobroRecibo;
use Modules\Tesoreria\ReciboCaja\DeudaPredial;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;

/**
 * The recorder writes what the Guardar button of teso-recibocaja.php wrote,
 * quirks included; each quirk has its own test so a later fix is a
 * deliberate change. The postings themselves were compared row by row with
 * the legacy screen on copies of three entities' databases.
 */
final class ReciboCajaRecorderTest extends TestCase
{
    use CashReceiptTables;
    use FakesAmsAnswers;

    public function test_an_other_collections_receipt_posts_its_incomes_and_closes_the_collection(): void
    {
        $con = $this->database();
        $this->otherCollection($con);

        // The AUTO_INCREMENT runs ahead of MAX + 1: the row still takes MAX + 1.
        $con->query('ALTER TABLE tesoreciboscaja AUTO_INCREMENT = 30');

        $number = $this->record($con, $this->receipt('3', '40'));

        // The number is the highest plus one, read before the receipt is inserted.
        $this->assertSame(8, $number);
        $this->assertSame(
            [['8', '2026-03-10', '2026', '40', 'caja', '110505', '', '1000', 'S', '3', 'Arriendo', 'ANA', '101']],
            $this->rows($con, 'SELECT id_recibos, fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, descripcion, usuario, tipo_mov FROM tesoreciboscaja WHERE id_recibos = 8'),
        );
        $this->assertSame([['1', '8', '5', '2026-03-10', 'Arriendo', '1000', '1000']], $this->rows($con, 'SELECT id_comp, numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito FROM comprobante_cab'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT id_comp FROM tesoreciboscaja WHERE id_recibos = 8'));
        $this->assertSame([
            ['5 8', '410505', '900', '01', 'Ingreso ARRIENDOS', '0', '1000', '2026'],
            ['5 8', '110505', '900', '01', 'Ingreso ARRIENDOS', '1000', '0', '2026'],
        ], $this->rows($con, 'SELECT id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, vigencia FROM comprobante_det ORDER BY id_det'));
        $this->assertSame(
            [['1.1.02', '8', '1000', '2026', 'N', '07', '1.2.1', '1.1.02.01', '16', 'CSF', '1']],
            $this->rows($con, 'SELECT cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto FROM pptorecibocajappto'),
        );
        $this->assertSame([['8', '07', '1000', 'S']], $this->rows($con, 'SELECT id_recibos, ingreso, valor, estado FROM tesoreciboscaja_det'));
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesorecaudos WHERE id_recaudo = 40'));
    }

    public function test_the_accounts_are_those_dated_strictly_before_the_receipt(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->conceptAccount($con, 'C7', '419999', debit: true, startsOn: '2026-03-10');
        $this->conceptAccount($con, 'C7', '418888', debit: true, startsOn: '2025-06-01');

        $this->record($con, $this->receipt('3', '40'));

        $this->assertSame([['418888'], ['110505']], $this->rows($con, 'SELECT cuenta FROM comprobante_det ORDER BY id_det'));
    }

    public function test_a_bank_receipt_debits_the_bank_account_of_the_number_typed(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->insert($con, 'tesobancosctas', ['cuenta' => '111005', 'tercero' => '800', 'ncuentaban' => '123-45', 'tipo' => 'Ahorros', 'estado' => 'S']);

        $this->record($con, $this->receipt('3', '40', mode: 'banco', bankAccount: '123-45'));

        $this->assertSame([['', '111005']], $this->rows($con, 'SELECT cuentacaja, cuentabanco FROM tesoreciboscaja WHERE id_recibos = 8'));
        $this->assertSame('111005', $this->rows($con, 'SELECT cuenta FROM comprobante_det ORDER BY id_det')[1][0]);
    }

    public function test_a_cash_receipt_debits_the_account_of_the_cash_box_chosen(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->insert($con, 'teso_cajas', ['id' => 2, 'nombre' => 'Caja sede norte', 'cuenta' => '110510', 'principal' => 0, 'estado' => 'S']);

        $this->record($con, $this->receipt('3', '40', cashBox: '2'), audit: new AuditContext(4, 63, 7, '10.0.0.1', '2026-03-10 09:00:00'));

        $this->assertSame([['110510', '']], $this->rows($con, 'SELECT cuentacaja, cuentabanco FROM tesoreciboscaja WHERE id_recibos = 8'));
        $this->assertSame('110510', $this->rows($con, 'SELECT cuenta FROM comprobante_det ORDER BY id_det')[1][0]);
        $this->assertStringContainsString('Recaudado en|Caja Caja sede norte', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_an_inactive_cash_box_is_refused(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->insert($con, 'teso_cajas', ['id' => 2, 'nombre' => 'Caja cerrada', 'cuenta' => '110510', 'principal' => 0, 'estado' => 'N']);

        try {
            $this->record($con, $this->receipt('3', '40', cashBox: '2'));
            $this->fail('An inactive cash box was accepted.');
        } catch (InvalidReciboCaja $e) {
            $this->assertSame('La caja elegida no existe o está inactiva; elija otra.', $e->getMessage());
        }
        $this->assertSame([], $this->rows($con, 'SELECT id_recibos FROM tesoreciboscaja WHERE id_recibos = 8'));
    }

    public function test_the_note_is_saved_with_an_empty_value(): void
    {
        $con = $this->database();
        $this->otherCollection($con);

        $this->record($con, $this->receipt('3', '40', note: 'Pago tardío'));

        $this->assertSame([['2026-03-10', 'x', 'teso', '5', '8', '0', 'Pago tardío']], $this->rows($con, 'SELECT fecha, usuario, modulo, tipo_documento, numero_documento, valor_total_transaccion, nota FROM teso_notasrevelaciones'));
    }

    public function test_the_charge_per_receipt_goes_first_and_is_credited_to_the_accounts_marked_as_credit(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->insert($con, 'tesoingresos', ['codigo' => '99', 'nombre' => 'Estampilla', 'tipo' => 'S', 'terceros' => '', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_det', ['codigo' => '99', 'concepto' => 'C9', 'porcentaje' => '100', 'cuentapres' => '', 'vigencia' => '2026', 'estado' => 'S']);
        $this->conceptAccount($con, 'C9', '419999', debit: false);

        $this->record($con, $this->receipt('3', '40'), new CobroRecibo('99', '2000', true));

        $this->assertSame([['99', '2000'], ['07', '1000']], $this->rows($con, 'SELECT ingreso, valor FROM tesoreciboscaja_det ORDER BY id_det'));
        $this->assertSame('419999', $this->rows($con, 'SELECT cuenta FROM comprobante_det ORDER BY id_det')[0][0]);
        $this->assertSame([['3000', '3000']], $this->rows($con, 'SELECT total_debito, total_credito FROM comprobante_cab'));
    }

    public function test_an_income_whose_percentages_do_not_add_up_to_100_is_refused_and_nothing_is_saved(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $con->query("UPDATE tesoingresos_det SET porcentaje = '70' WHERE codigo = '07'");

        $this->assertUnparametrized($con, 'El ingreso 07 - Arriendos está mal parametrizado', 'Los porcentajes suman 70 y deben sumar 100.');
    }

    public function test_an_income_whose_concept_has_no_debit_account_is_refused_instead_of_leaving_the_entry_out(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $con->query("UPDATE conceptoscontables_det SET debito = 'N', credito = 'S' WHERE codigo = 'C7'");

        $this->assertUnparametrized($con, 'El ingreso 07', 'El concepto C7 no existe o no tiene cuenta contable activa con Débito = S');
    }

    public function test_an_income_with_a_budget_account_that_is_not_selected_or_has_no_source_is_refused(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $con->query("UPDATE tesoingresos_det SET cuentapres = '9.9' WHERE codigo = '07'");
        $this->assertUnparametrized($con, 'El ingreso 07', 'La cuenta presupuestal 9.9 no está entre las cuentas de ingresos seleccionadas.');

        $con->query("UPDATE tesoingresos_det SET cuentapres = '1.1.02', fuente = '' WHERE codigo = '07'");
        $this->assertUnparametrized($con, 'El ingreso 07', 'Falta la fuente de financiación');
    }

    public function test_an_income_to_classify_p64_is_saved_even_though_its_concept_has_no_debit_account(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->insert($con, 'tesoingresos', ['codigo' => 'P64', 'nombre' => 'Por clasificar', 'tipo' => 'C', 'terceros' => '', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_det', ['codigo' => 'P64', 'concepto' => 'C9', 'porcentaje' => '100', 'cuentapres' => '', 'vigencia' => '2026', 'estado' => 'S']);
        $this->conceptAccount($con, 'C9', '240720001', debit: false);
        $this->insert($con, 'tesorecaudos_det', ['id_recaudo' => 40, 'ingreso' => 'P64', 'valor' => 500, 'estado' => 'S']);

        $this->record($con, $this->receipt('3', '40'));

        $this->assertSame([['P64', '500'], ['07', '1000']], $this->rows($con, "SELECT ingreso, valor FROM tesoreciboscaja_det WHERE ingreso IN ('P64', '07') ORDER BY ingreso DESC"));
    }

    public function test_the_charge_per_receipt_is_checked_against_the_accounts_marked_as_credit(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->insert($con, 'tesoingresos', ['codigo' => '99', 'nombre' => 'Estampilla', 'tipo' => 'S', 'terceros' => '', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_det', ['codigo' => '99', 'concepto' => 'C9', 'porcentaje' => '100', 'cuentapres' => '', 'vigencia' => '2026', 'estado' => 'S']);
        // The charge posts the accounts marked N: C9 only has one marked S.
        $this->conceptAccount($con, 'C9', '419999', debit: true);

        try {
            $this->record($con, $this->receipt('3', '40'), new CobroRecibo('99', '2000', true));
            $this->fail('It saved an income that is not parametrized.');
        } catch (InvalidReciboCaja $e) {
            $this->assertStringContainsString('El concepto C9 no existe o no tiene cuenta contable activa con Débito = N', $e->getMessage());
        }
    }

    public function test_a_collection_with_an_active_receipt_is_refused(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 3, 'id_recaudo' => 40, 'tipo' => '3', 'estado' => 'S']);
        $con->query("UPDATE tesorecaudos SET estado = 'S'");

        $this->expectExceptionMessage('Ya Existe un Recibo de Caja para esta Liquidación');

        $this->record($con, $this->receipt('3', '40'));
    }

    public function test_a_closed_period_is_refused(): void
    {
        $con = $this->database();
        $this->otherCollection($con);

        $this->expectExceptionMessage('No Tiene los Permisos para Modificar este Documento');

        $this->record($con, $this->receipt('3', '40', date: '2019-12-31'));
    }

    public function test_a_date_before_the_settlement_is_refused_for_each_type_and_nothing_is_saved(): void
    {
        $types = ['otherCollection' => ['3', '40', 'tesorecaudos'], 'propertyTax' => ['1', '31', 'tesoliquidapredial'], 'industryAndCommerce' => ['2', '50', 'tesoindustria']];
        foreach ($types as $seed => [$type, $settlement, $table]) {
            $con = $this->database();
            $this->{$seed}($con);
            $con->query("UPDATE {$table} SET fecha = '2026-03-10'");
            $before = $this->snapshot($con);

            try {
                $this->record($con, $this->receipt($type, $settlement, date: '2026-03-09'));
                $this->fail("{$seed}: it was saved before its settlement.");
            } catch (InvalidReciboCaja $e) {
                $this->assertSame("La fecha del recibo no puede ser anterior a la de la liquidación {$settlement} (10/03/2026).", $e->getMessage());
            }
            $this->assertSame([$before, []], [$this->snapshot($con), $this->amsPayments()], $seed);
            $this->assertSame('2026-03-10', $this->recorder($con)->preview($this->receipt($type, $settlement), CobroRecibo::none())['settlement']->toArray()['date']);

            // El mismo día sí.
            $this->record($con, $this->receipt($type, $settlement, date: '2026-03-10'));
        }
    }

    public function test_a_date_before_the_last_receipt_needs_the_notice_accepted_and_the_answer_is_audited(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $con->query("UPDATE tesoreciboscaja SET fecha = '2026-03-15' WHERE id_recibos = 7");
        $audit = new AuditContext(4, 63, 7, '10.0.0.1', '2026-03-16 09:00:00');
        $before = $this->snapshot($con);

        foreach (['', '6', 'on'] as $accepted) {
            try {
                $this->record($con, $this->receipt('3', '40', acceptedNotice: $accepted), audit: $audit);
                $this->fail('It was saved without accepting the notice.');
            } catch (InvalidReciboCaja $e) {
                $this->assertSame('Falta aceptar el aviso: la fecha es anterior a la del recibo 7 (15/03/2026).', $e->getMessage());
            }
        }
        $this->assertSame($before, $this->snapshot($con));

        $this->record($con, $this->receipt('3', '40', acceptedNotice: '7'), audit: $audit);
        $this->assertContains(
            'Aviso de la fecha|Leído y aceptado por el usuario: la fecha es anterior a la del recibo 7 (15/03/2026)',
            json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera'],
        );
    }

    public function test_the_notice_is_only_for_an_earlier_date_and_skips_voided_receipts_and_reversals(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoreciboscaja SET fecha = '2026-03-10' WHERE id_recibos = 7");
        foreach ([8 => ['N', '101'], 9 => ['R', '101'], 10 => ['S', '301']] as $number => [$status, $movement]) {
            $this->insert($con, 'tesoreciboscaja', ['id_recibos' => $number, 'fecha' => '2026-12-31', 'estado' => $status, 'tipo_mov' => $movement]);
        }
        $notice = new ReciboCajaAvisoFecha($con);

        $this->assertNull($notice->notice('2026-03-10'));
        $this->assertSame(['number' => 7, 'date' => '2026-03-10'], $notice->notice('2026-03-09'));
        $this->assertSame('', $notice->answer('2026-03-10', 7));
        $con->query('DELETE FROM tesoreciboscaja');
        $this->assertNull($notice->notice('2026-03-09'));
    }

    public function test_a_taken_number_is_refused_so_the_screen_can_show_the_next_one(): void
    {
        $con = $this->database();
        $this->otherCollection($con);

        $this->expectExceptionMessage('El recibo 7 ya existe; se asignó el siguiente número, guarde de nuevo.');

        $this->record($con, $this->receipt('3', '40', screenNumber: '7'));
    }

    public function test_a_settlement_that_is_not_active_is_refused(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $con->query("UPDATE tesorecaudos SET estado = 'P'");

        $this->expectExceptionMessage('No hay una liquidación activa número 40.');

        $this->record($con, $this->receipt('3', '40'));
    }

    public function test_a_property_tax_receipt_is_told_to_ams_and_takes_the_number_the_database_gives(): void
    {
        $con = $this->database();
        $this->propertyTax($con);

        $number = $this->record($con, $this->receipt('1', '31', screenNumber: '20'));

        $this->assertSame(8, $number);
        $this->assertSame(['GET /documents/31', 'POST /payment-receipts'], $this->amsPaths());
        $this->assertSame([['1500', 31]], $this->amsPayments());
        $this->assertSame([['invoice', '31']], $this->rows($con, 'SELECT origen_tipo, origen_id FROM tesoreciboscaja WHERE id_recibos = 8'));
        $this->assertSame(
            [['8', '1', '31', '1500', '1', 'Predial Cod Catastral No 01020003 000 001', '']],
            $this->rows($con, 'SELECT id_recibos, id_comp, id_recaudo, valor, tipo, descripcion, tipo_mov FROM tesoreciboscaja WHERE id_recibos = 8'),
        );
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT pago FROM tesoprediosavaluos'));
        // The legacy screen appended the current year's line again to the detail.
        $this->assertSame([['01', '1500'], ['01', '1500']], $this->rows($con, 'SELECT ingreso, valor FROM tesoreciboscaja_det ORDER BY id_det'));
    }

    /** The receipt is saved all the same: AMS gets it later. */
    public function test_a_property_tax_receipt_is_saved_when_ams_does_not_take_the_notice(): void
    {
        $con = $this->database();
        $this->propertyTax($con);
        $this->amsWillAnswerDocument($this->document($con));
        $this->amsWillNotAnswer();

        $saved = $this->recorder($con)->record($this->receipt('1', '31'), 'zz', 'ANA', 'x', CobroRecibo::none());

        $this->assertSame([8, 'aviso a AMS pendiente'], [$saved->number, $saved->notice]);
        $this->assertSame([['fin:receipt:8:0', 'pendiente', '1']], $this->rows($con, 'SELECT llave, estado, intentos FROM ams_salidas'));
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
    }

    public function test_a_property_tax_receipt_whose_voucher_cannot_be_saved_is_not_paid_in_ams(): void
    {
        $con = $this->database();
        $this->propertyTax($con);
        $con->query("DELETE FROM conceptoscontables_det WHERE tipo = 'PR'");

        try {
            $this->record($con, $this->receipt('1', '31'));
            $this->fail('A receipt without voucher lines was saved.');
        } catch (InvalidReciboCaja $e) {
            $this->assertStringContainsString('Faltan cuentas contables para recaudar esta liquidación: 2026: predial', $e->getMessage());
        }

        $this->assertSame([], $this->amsPayments());
        $this->assertSame([], $this->rows($con, 'SELECT * FROM ams_salidas'));
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoreciboscaja WHERE tipo = 1'));
    }

    /** A receipt is never saved without its message: AMS would charge the document again. */
    public function test_a_property_tax_receipt_whose_message_cannot_be_queued_is_not_saved(): void
    {
        $con = $this->database();
        $this->propertyTax($con);
        $this->takeMessageKey($con, 'fin:receipt:8:0');

        try {
            $this->record($con, $this->receipt('1', '31'));
            $this->fail('A receipt was saved without its message.');
        } catch (\mysqli_sql_exception) {
        }

        $this->assertSame([], $this->amsPayments());
        $this->assertSame([], $this->rows($con, 'SELECT * FROM tesoreciboscaja WHERE tipo = 1'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoliquidapredial'));
    }

    public function test_an_industry_number_with_an_active_voucher_is_refused(): void
    {
        $con = $this->database();
        $this->industryAndCommerce($con);
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (8, 5, '2026-01-01', 'X', 0, 0, 0, 0, '1')");

        try {
            $this->record($con, $this->receipt('2', '50'));
            $this->fail('A receipt whose number has an active voucher was saved.');
        } catch (InvalidReciboCaja) {
        }

        $this->assertSame([], $this->rows($con, "SELECT * FROM tesoreciboscaja WHERE tipo = '2'"));
    }

    public function test_an_industry_receipt_takes_the_highest_number_plus_one_and_marks_every_installment_with_its_voucher(): void
    {
        $con = $this->database();
        $this->industryAndCommerce($con);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 2, 'id_comp' => 0, 'id_recaudo' => 50, 'tipo' => '2', 'estado' => 'S']);
        // The AUTO_INCREMENT runs ahead of MAX + 1: the row, the voucher and the detail still take MAX + 1.
        $con->query('ALTER TABLE tesoreciboscaja AUTO_INCREMENT = 30');

        $number = $this->record($con, $this->receipt('2', '50'));

        $this->assertSame(8, $number);
        $this->assertSame([['2', '1'], ['8', '1']], $this->rows($con, "SELECT id_recibos, id_comp FROM tesoreciboscaja WHERE tipo = '2' ORDER BY id_recibos"));
        $this->assertSame([['8']], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab'));
        $this->assertSame([['8', '01', '500']], $this->rows($con, 'SELECT id_recibos, ingreso, valor FROM tesoreciboscaja_det'));
        $this->assertSame([['S', '1']], $this->rows($con, 'SELECT estado, pagos FROM tesoindustria'));
    }

    public function test_the_last_industry_installment_closes_the_settlement(): void
    {
        $con = $this->database();
        $this->industryAndCommerce($con);
        $con->query('UPDATE tesoindustria SET pagos = 1');

        $this->record($con, $this->receipt('2', '50', screenNumber: '20'));

        $this->assertSame([['P', '2']], $this->rows($con, 'SELECT estado, pagos FROM tesoindustria'));
    }

    public function test_another_taxpayer_goes_on_the_receipt_and_its_voucher_but_not_on_the_settlement(): void
    {
        foreach (['otherCollection' => ['3', '40', 'tesorecaudos'], 'propertyTax' => ['1', '31', 'tesoliquidapredial'], 'industryAndCommerce' => ['2', '50', 'tesoindustria']] as $seed => [$type, $settlement, $table]) {
            $con = $this->database();
            $this->{$seed}($con);
            $this->insert($con, 'terceros', ['cedulanit' => '700', 'razonsocial' => 'LUIS GIL', 'estado' => 'S']);
            $receipt = ReciboCaja::fromInput($this->input($type, $settlement) + ['tercero' => ' 700 ']);

            $number = $this->record($con, $receipt, audit: new AuditContext(4, 63, 7, '10.0.0.1', '2026-03-10 09:00:00'));

            $this->assertSame([['700']], $this->rows($con, "SELECT contribuyente FROM tesoreciboscaja WHERE id_recibos = {$number}"), $seed);
            $this->assertSame([['700']], $this->rows($con, 'SELECT DISTINCT tercero FROM comprobante_det'), $seed);
            $this->assertSame([['900']], $this->rows($con, "SELECT tercero FROM {$table}"), $seed);
            $header = json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera'];
            $this->assertContains('Contribuyente|700 - LUIS GIL', $header, $seed);
            $this->assertNotEmpty(preg_grep('/^Contribuyente de la liquidación\|900/', $header), $seed);
        }
    }

    public function test_the_settlements_taxpayer_is_not_stored_and_an_unknown_one_is_refused(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $unknown = ReciboCaja::fromInput($this->input('3', '40') + ['tercero' => '701']);

        $this->assertStringContainsString('701 no existe', $this->recorder($con)->preview($unknown, CobroRecibo::none())['error']);
        $before = $this->snapshot($con);
        try {
            $this->record($con, $unknown);
            $this->fail('It was saved with an unknown taxpayer.');
        } catch (InvalidReciboCaja $e) {
            $this->assertStringContainsString('701 no existe', $e->getMessage());
        }
        $this->assertSame($before, $this->snapshot($con));

        $this->record($con, ReciboCaja::fromInput($this->input('3', '40') + ['tercero' => '900']));
        $this->assertSame([['']], $this->rows($con, 'SELECT contribuyente FROM tesoreciboscaja WHERE id_recibos = 8'));
    }

    public function test_the_creation_is_audited(): void
    {
        $con = $this->database();
        $this->otherCollection($con);

        $this->record($con, $this->receipt('3', '40'), audit: new AuditContext(4, 63, 7, '10.0.0.1', '2026-03-10 09:00:00'));

        $this->assertSame([['4', '63', '7', 'Recibo de caja', '8']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, nombre_funcion, consecutivo FROM auditoria'));
    }

    public function test_the_preview_shows_what_saving_writes_for_each_type_and_writes_nothing(): void
    {
        foreach (['otherCollection' => ['3', '40'], 'propertyTax' => ['1', '31'], 'industryAndCommerce' => ['2', '50']] as $seed => [$type, $settlement]) {
            $con = $this->database();
            $this->{$seed}($con);
            $before = $this->snapshot($con);

            $preview = $this->recorder($con)->preview($this->receipt($type, $settlement), CobroRecibo::none());

            $this->assertSame('', $preview['error'], $seed);
            $this->assertSame($before, $this->snapshot($con), $seed);
            $this->assertSame([], $this->amsPaths());

            $this->record($con, $this->receipt($type, $settlement));
            $this->assertNotSame([], $preview['voucher'], $seed);
            $this->assertSame(
                $this->rows($con, 'SELECT cuenta, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'),
                array_map(static fn (ComprobanteLine $line): array => [$line->account, $line->costCenter, $line->detail, (string) (float) $line->debit, (string) (float) $line->credit], $preview['voucher']),
                $seed,
            );
            $this->assertSame(
                $this->rows($con, 'SELECT cuenta, fuente, seccion_presupuestal, medio_pago, vigencia_gasto, valor, productoservicio, tipo, ingreso FROM pptorecibocajappto ORDER BY id'),
                array_map(array_values(...), $preview['budget']),
                $seed,
            );
            $this->amsCalls = [];
        }
    }

    public function test_the_preview_without_a_cash_box_or_account_has_the_budget_but_not_the_voucher(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $draft = ReciboCaja::draft(['tipo' => '3', 'liquidacion' => '40', 'fecha' => '2026-03-10', 'vigencia' => '2026']);

        $preview = $this->recorder($con)->preview($draft, CobroRecibo::none());

        $this->assertSame(['1.1.02'], array_column($preview['budget'], 'account'));
        $this->assertSame([[], ''], [$preview['voucher'], $preview['error']]);
        $this->assertSame('Arriendo', $preview['settlement']->concept);
    }

    public function test_the_preview_says_why_the_receipt_cannot_be_saved(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $con->query("UPDATE tesoingresos_det SET porcentaje = '70' WHERE codigo = '07'");
        $this->propertyTax($con);
        $con->query("DELETE FROM conceptoscontables_det WHERE tipo = 'PR'");
        $recorder = $this->recorder($con);

        $this->assertStringContainsString('Los porcentajes suman 70', $recorder->preview($this->receipt('3', '40'), CobroRecibo::none())['error']);
        $this->assertStringContainsString('Faltan cuentas contables', $recorder->preview($this->receipt('1', '31'), CobroRecibo::none())['error']);

        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 3, 'id_recaudo' => 31, 'tipo' => '1', 'estado' => 'S']);
        $this->assertSame('Ya Existe un Recibo de Caja para esta Liquidacion Predial', $recorder->preview($this->receipt('1', '31'), CobroRecibo::none())['error']);
        $this->assertSame('La caja elegida no existe o está inactiva; elija otra.', $recorder->preview($this->receipt('1', '31', cashBox: '9'), CobroRecibo::none())['error']);
    }

    public function test_the_preview_of_a_settlement_that_is_not_active_is_refused(): void
    {
        $this->expectExceptionMessage('No hay una liquidación activa número 99.');

        $this->recorder($this->database())->preview($this->receipt('3', '99'), CobroRecibo::none());
    }

    public function test_an_excess_as_income_credits_the_income_and_adds_its_rubro(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->adjustments($con);

        $this->record($con, $this->paid('3', '40', ['pago' => 'mayor', 'recibido' => '1000.5', 'mayor_destino' => 'ingreso']));

        $this->assertSame([['1000.5', 'mayor', '0.5', '109', '']], $this->rows($con, 'SELECT valor, ajuste_tipo, ajuste_valor, ajuste_ingreso, ajuste_cuenta FROM tesoreciboscaja WHERE id_recibos = 8'));
        // La cuenta crédito del concepto, no la cuenta por cobrar que marca como débito: nadie la causó.
        $this->assertSame([['410505', '0', '1000'], ['110505', '1000', '0'], ['480825', '0', '0.5'], ['110505', '0.5', '0']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['1.1.02', '1000', '07'], ['1.1.02', '0.5', '109']], $this->rows($con, 'SELECT cuenta, valor, ingreso FROM pptorecibocajappto ORDER BY id'));
        $this->assertSame([['07', '1000'], ['109', '0.5']], $this->rows($con, 'SELECT ingreso, valor FROM tesoreciboscaja_det ORDER BY id_det'));
    }

    public function test_an_excess_in_favor_of_the_taxpayer_is_a_liability_without_budget(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->adjustments($con);

        $this->record($con, $this->paid('3', '40', ['pago' => 'mayor', 'recibido' => '1200', 'mayor_destino' => 'saldo']), audit: new AuditContext(4, 63, 7, '10.0.0.1', '2026-03-10 09:00:00'));

        $this->assertSame([['1200', 'mayor', '200', '', '249039']], $this->rows($con, 'SELECT valor, ajuste_tipo, ajuste_valor, ajuste_ingreso, ajuste_cuenta FROM tesoreciboscaja WHERE id_recibos = 8'));
        $this->assertSame([['110505', '1200', '0'], ['249039', '0', '200'], ['410505', '0', '1000']], $this->totals($con));
        $this->assertSame([['1000']], $this->rows($con, 'SELECT SUM(valor) FROM pptorecibocajappto'));
        $this->assertSame([['07', '1000']], $this->rows($con, 'SELECT ingreso, valor FROM tesoreciboscaja_det'));
        $detail = $this->rows($con, 'SELECT detalle FROM auditoria')[0][0];
        foreach (['Total|$1,000.00', 'Valor recibido|$1,200.00', 'Mayor valor pagado|$200.00', 'Saldo a favor, cuenta 249039'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
    }

    public function test_a_short_payment_closes_the_settlement_and_only_what_came_in_goes_to_the_budget(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->adjustments($con);

        $this->record($con, $this->paid('3', '40', ['pago' => 'menor', 'recibido' => '999.25']));

        $this->assertSame([['999.25', 'menor', '0.75', '580490']], $this->rows($con, 'SELECT valor, ajuste_tipo, ajuste_valor, ajuste_cuenta FROM tesoreciboscaja WHERE id_recibos = 8'));
        $this->assertSame([
            ['410505', '01', 'Ingreso ARRIENDOS', '0', '1000'],
            ['110505', '01', 'Ingreso ARRIENDOS', '999.25', '0'],
            ['580490', '01', 'Menor valor pagado: Ingreso ARRIENDOS', '0.75', '0'],
        ], $this->rows($con, 'SELECT cuenta, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['999.25']], $this->rows($con, 'SELECT valor FROM pptorecibocajappto'));
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesorecaudos WHERE id_recaudo = 40'));
    }

    public function test_a_property_tax_receipt_in_two_accounts_pays_the_whole_invoice_in_ams(): void
    {
        $con = $this->database();
        $this->propertyTax($con);
        $this->adjustments($con);

        $number = $this->record($con, $this->paid('1', '31', ['pago' => 'menor', 'recibido' => '1499', 'cuentas' => [['123-45', '1000'], ['678', '499']]]));

        $this->assertSame([['111005', '1000', '0'], ['111006', '499', '0'], ['410205', '0', '1500'], ['580490', '1', '0']], $this->totals($con));
        $this->assertSame([['111005', '1499']], $this->rows($con, "SELECT cuentabanco, valor FROM tesoreciboscaja WHERE id_recibos = {$number}"));
        $this->assertSame([[(string) $number, '1', '111005', '123-45', '1000'], [(string) $number, '2', '111006', '678', '499']], $this->rows($con, 'SELECT id_recibo, orden, cuenta, numero, valor FROM tesoreciboscaja_cuentas ORDER BY orden'));
        $this->assertSame([['1499']], $this->rows($con, 'SELECT SUM(valor) FROM pptorecibocajappto'));
        $this->assertSame([['1500', 31]], $this->amsPayments());
        $this->assertSame(['1499', ['kind' => 'short', 'amount' => '1']], [$this->amsBody(1)['received'], $this->amsBody(1)['adjustment']]);
    }

    /** Los informes quitan la última línea del detalle de predial, que se guarda repetida. */
    public function test_the_excess_of_a_property_tax_receipt_goes_first_in_its_detail(): void
    {
        $con = $this->database();
        $this->propertyTax($con);
        $this->adjustments($con);

        $this->record($con, $this->paid('1', '31', ['pago' => 'mayor', 'recibido' => '1501', 'mayor_destino' => 'ingreso']));

        $this->assertSame([['109', '1'], ['01', '1500'], ['01', '1500']], $this->rows($con, 'SELECT ingreso, valor FROM tesoreciboscaja_det ORDER BY id_det'));
    }

    public function test_a_payment_that_does_not_add_up_or_is_not_configured_is_refused_and_nothing_is_saved(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $two = [['123-45', '600'], ['678', '400']];
        $refused = function (array $payment, string $message) use ($con): void {
            $before = $this->snapshot($con);
            try {
                $this->record($con, $this->paid('3', '40', $payment));
                $this->fail("It saved: {$message}");
            } catch (InvalidReciboCaja $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
            $this->assertSame($before, $this->snapshot($con));
            $this->assertStringContainsString($message, $this->recorder($con)->preview($this->paid('3', '40', $payment), CobroRecibo::none())['error']);
        };

        $refused(['pago' => 'menor', 'recibido' => '990'], 'Falta la cuenta del menor valor pagado');
        $refused(['pago' => 'mayor', 'recibido' => '1100', 'mayor_destino' => 'ingreso'], 'Falta el ingreso del mayor valor pagado');
        $refused(['pago' => 'mayor', 'recibido' => '1100', 'mayor_destino' => 'saldo'], 'Falta la cuenta de los saldos a favor');
        $this->adjustments($con);
        $refused(['pago' => 'menor', 'recibido' => '949.99'], 'Faltan $50.01 y el tope del menor valor pagado es $50.00.');
        foreach (['0', '1000', '1000.01', '', 'x'] as $received) {
            $refused(['pago' => 'menor', 'recibido' => $received], 'más que cero y menos que el total');
        }
        foreach (['1000', '999', ''] as $received) {
            $refused(['pago' => 'mayor', 'recibido' => $received, 'mayor_destino' => 'saldo'], 'debe ser más que el total');
        }
        $refused(['cuentas' => [['123-45', '600'], ['678', '300']]], 'suman $900.00 y se recibieron $1,000.00');
        $refused(['cuentas' => [['123-45', '600'], ['123-45', '400']]], 'está repetida');
        $refused(['cuentas' => [['123-45', '1000'], ['678', '0']]], 'Escriba cuánto entró a la cuenta 678');
        $refused(['cuentas' => [['123-45', '600'], ['999', '400']]], 'La cuenta bancaria 999 no existe');
        $refused(['cuentas' => [['123-45', '600'], ['', '400']]], 'Elija todas las cuentas');
        $refused(['cuentas' => $two, 'cuenta' => '678'], 'debe ser la primera');

        $con->query("UPDATE conceptoscontables_det SET estado = 'N' WHERE codigo = 'X9' AND credito = 'S'");
        $refused(['pago' => 'mayor', 'recibido' => '1100', 'mayor_destino' => 'ingreso'], '109');
    }

    /** La cuota de industria y comercio también se puede repartir; el detalle guarda el ingreso de último. */
    public function test_an_industry_installment_is_split_and_the_preview_matches_what_is_saved(): void
    {
        $con = $this->database();
        $this->industryAndCommerce($con);
        $this->adjustments($con);
        $con->query("INSERT INTO dominios (nombre_dominio, valor_inicial) VALUES ('CUENTA_MILES', '580491')");
        $receipt = $this->paid('2', '50', ['pago' => 'mayor', 'recibido' => '510', 'mayor_destino' => 'ingreso', 'cuentas' => [['123-45', '10'], ['678', '500']]]);

        $preview = $this->recorder($con)->preview($receipt, CobroRecibo::none());
        $this->record($con, $receipt);

        $this->assertSame('', $preview['error']);
        $this->assertSame(
            array_map(static fn (ComprobanteLine $line): array => [$line->account, (string) (float) $line->debit, (string) (float) $line->credit], $preview['voucher']),
            $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'),
        );
        $this->assertSame([['111005', '10', '0'], ['111006', '500', '0'], ['480825', '0', '10'], ['580491', '0', '500']], $this->totals($con));
        $this->assertSame([['01', '500'], ['109', '10']], $this->rows($con, 'SELECT ingreso, valor FROM tesoreciboscaja_det ORDER BY id_det'));
    }

    public function test_the_draft_keeps_the_payment_without_a_destination(): void
    {
        $con = $this->database();
        $this->otherCollection($con);
        $this->adjustments($con);
        $draft = ReciboCaja::draft(['tipo' => '3', 'liquidacion' => '40', 'fecha' => '2026-03-10', 'vigencia' => '2026', 'pago' => 'menor', 'recibido' => '990']);

        $preview = $this->recorder($con)->preview($draft, CobroRecibo::none());

        $this->assertSame(['', ['990']], [$preview['error'], array_column($preview['budget'], 'value')]);
    }

    /**
     * Los parámetros del mayor y el menor valor (tope 50), el ingreso 109 y dos
     * cuentas bancarias: 111005 (123-45) y 111006 (678).
     */
    private function adjustments(mysqli $con): void
    {
        foreach (['CUENTA' => '580490', 'TOPE' => '50'] as $name => $value) {
            $this->insert($con, 'dominios', ['nombre_dominio' => "RECIBO_MENOR_VALOR_{$name}", 'valor_inicial' => $value]);
        }
        $this->insert($con, 'dominios', ['nombre_dominio' => 'RECIBO_MAYOR_VALOR_INGRESO', 'valor_inicial' => '109']);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'RECIBO_SALDO_FAVOR_CUENTA', 'valor_inicial' => '249039']);
        $this->insert($con, 'tesoingresos', ['codigo' => '109', 'nombre' => 'Mayor valor', 'tipo' => 'S', 'terceros' => '', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_det', ['codigo' => '109', 'concepto' => 'X9', 'porcentaje' => '100', 'cuentapres' => '1.1.02', 'cuenta_clasificadora' => '1.1.02.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'estado' => 'S']);
        $this->conceptAccount($con, 'X9', '138490', debit: true);
        $this->conceptAccount($con, 'X9', '480825', debit: false);
        $this->banks($con);
    }

    private function banks(mysqli $con): void
    {
        foreach (['111005' => '123-45', '111006' => '678'] as $account => $number) {
            $this->insert($con, 'tesobancosctas', ['cuenta' => (string) $account, 'tercero' => '800', 'ncuentaban' => $number, 'tipo' => 'Ahorros', 'estado' => 'S']);
        }
    }

    /**
     * Un recibo con lo que diga $payment; cuentas es [[número, valor], …].
     *
     * @param  array<string, mixed>  $payment
     */
    private function paid(string $type, string $settlement, array $payment): ReciboCaja
    {
        $accounts = $payment['cuentas'] ?? [];
        $payment['cuentas'] = $accounts === [] ? '' : json_encode(array_map(static fn (array $account): array => ['number' => $account[0], 'value' => $account[1]], $accounts));

        return ReciboCaja::fromInput($payment + $this->input($type, $settlement, $accounts === [] ? 'caja' : 'banco', $accounts[0][0] ?? ''));
    }

    /**
     * @return list<list<string>> cuenta, débito y crédito del comprobante
     */
    private function totals(mysqli $con): array
    {
        return $this->rows($con, 'SELECT cuenta, SUM(valdebito), SUM(valcredito) FROM comprobante_det GROUP BY cuenta ORDER BY cuenta');
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $this->insert($con, 'tesoparametros', ['cuentacaja' => '110505', 'cobro_ambiental' => 'N']);
        $this->insert($con, 'teso_cajas', ['id' => 1, 'nombre' => 'Caja principal', 'cuenta' => '110505', 'principal' => 1, 'estado' => 'S']);
        $this->insert($con, 'centrocostos_seccionpresupuestal', ['id_sp' => '16']);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => 'zz', 'valor_final' => '2020-01-01', 'tipo' => '2026']);
        $this->insert($con, 'terceros', ['cedulanit' => '900', 'razonsocial' => 'ANA PEREZ']);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 7, 'id_recaudo' => 1, 'tipo' => '3', 'estado' => 'S']);

        return $con;
    }

    /**
     * Collection 40: one line of income 07 (100% to concept C7 and to budget account 1.1.02).
     */
    private function otherCollection(mysqli $con): void
    {
        $this->insert($con, 'tesorecaudos', ['id_recaudo' => 40, 'tercero' => '900', 'valortotal' => 1000, 'concepto' => 'Arriendo', 'estado' => 'S']);
        $this->insert($con, 'tesorecaudos_det', ['id_recaudo' => 40, 'ingreso' => '07', 'valor' => 1000, 'estado' => 'S']);
        $this->insert($con, 'tesoingresos', ['codigo' => '07', 'nombre' => 'Arriendos', 'tipo' => 'S', 'terceros' => '', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_det', ['codigo' => '07', 'concepto' => 'C7', 'porcentaje' => '100', 'cuentapres' => '1.1.02', 'cuenta_clasificadora' => '1.1.02.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'estado' => 'S']);
        $this->conceptAccount($con, 'C7', '410505', debit: true);
    }

    /**
     * Settlement 31: the current year of an urban property.
     */
    private function propertyTax(mysqli $con): void
    {
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 31, 'codigocatastral' => '01020003', 'vigencia' => '2026', 'tercero' => '900', 'totaliquida' => 1500, 'concepto' => 'Predial', 'estado' => 'S', 'ord' => '000', 'tot' => '001']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'vigliquidada' => '2026', 'predial' => 1500, 'totaliquidavig' => 1500, 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_predial', ['codigo' => '01', 'nombre' => 'Predial vigente']);
        $this->insert($con, 'tesoingresos_predial_det', ['codigo' => '01', 'concepto' => '20', 'porcentaje' => '100', 'cuentapres' => '1.1.01', 'estado' => 'S', 'vigencia' => '2026', 'fuente' => '1.2.1']);
        $this->insert($con, 'conceptoscontables_det', [
            'codigo' => '20', 'tipo' => 'PR', 'tipocuenta' => 'N', 'cuenta' => '410205', 'cc' => '01',
            'debito' => 'S', 'credito' => 'N', 'estado' => 'S', 'modulo' => '4', 'fechainicial' => '2022-01-01',
        ]);
        $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => '01020003', 'vigencia' => '2026', 'pago' => 'N']);
    }

    /**
     * Settlement 50: two installments of 500 of income 01.
     */
    private function industryAndCommerce(mysqli $con): void
    {
        $this->insert($con, 'tesoindustria', ['id_industria' => 50, 'ageliquidado' => '2025', 'tercero' => '900', 'valortotal' => 1000, 'estado' => 'S', 'ncuotas' => 2, 'pagos' => 0, 'tipoingreso' => '01']);
        $this->insert($con, 'tesoindustria_det', ['id_industria' => 50, 'industria' => 1000]);
        $this->insert($con, 'tesoingresos_ica', ['codigo' => '01', 'nombre' => 'Industria y comercio', 'estado' => 'S']);
    }

    private function conceptAccount(mysqli $con, string $concept, string $account, bool $debit, string $startsOn = '2022-01-01'): void
    {
        $this->insert($con, 'conceptoscontables_det', [
            'codigo' => $concept, 'tipo' => 'C', 'tipocuenta' => 'N', 'cuenta' => $account, 'cc' => '01',
            'debito' => $debit ? 'S' : 'N', 'credito' => $debit ? 'N' : 'S', 'estado' => 'S', 'modulo' => '4', 'fechainicial' => $startsOn,
        ]);
    }

    private function assertUnparametrized(mysqli $con, string $header, string $reason): void
    {
        $receipts = $this->rows($con, 'SELECT COUNT(*) FROM tesoreciboscaja');
        try {
            $this->record($con, $this->receipt('3', '40'));
            $this->fail('It saved an income that is not parametrized.');
        } catch (InvalidReciboCaja $e) {
            $this->assertStringContainsString($header, $e->getMessage());
            $this->assertStringContainsString($reason, $e->getMessage());
        }

        $this->assertSame($receipts, $this->rows($con, 'SELECT COUNT(*) FROM tesoreciboscaja'));
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM pptorecibocajappto)'));
    }

    private function receipt(string $type, string $settlement, string $mode = 'caja', string $bankAccount = '', string $note = '', string $date = '2026-03-10', string $screenNumber = '8', string $cashBox = '1', string $acceptedNotice = ''): ReciboCaja
    {
        return ReciboCaja::fromInput($this->input($type, $settlement, $mode, $bankAccount, $note, $date, $screenNumber, $cashBox, $acceptedNotice));
    }

    /**
     * @return array<string, string>
     */
    private function input(string $type, string $settlement, string $mode = 'caja', string $bankAccount = '', string $note = '', string $date = '2026-03-10', string $screenNumber = '8', string $cashBox = '1', string $acceptedNotice = ''): array
    {
        return [
            'tipo' => $type, 'liquidacion' => $settlement, 'fecha' => $date, 'vigencia' => '2026', 'numero' => $screenNumber,
            'modo' => $mode, 'cuenta' => $bankAccount, 'cash_box' => $cashBox, 'concepto' => '', 'nota' => $note, 'acepta_aviso' => $acceptedNotice,
        ];
    }

    /** AMS confirms the debt of the copy, and takes the notice. */
    private function record(mysqli $con, ReciboCaja $receipt, ?CobroRecibo $fee = null, ?AuditContext $audit = null): int
    {
        $this->amsAnswers = null;
        $this->amsCalls = [];
        if ($receipt->type === TipoRecibo::PropertyTax) {
            $this->amsWillAnswerDocument($this->document($con));
            $this->amsWillAnswerAs('payment_receipt', 'recorded');
        }

        return $this->recorder($con)->record($receipt, 'zz', 'ANA', 'x', $fee ?? CobroRecibo::none(), $audit)->number;
    }

    private function recorder(mysqli $con): ReciboCajaRecorder
    {
        $ams = $this->ams();

        return new ReciboCajaRecorder($con, new ReciboCajaCatalog($con), new PeriodoCerrado($con), new DeudaPredial($con, $ams), new AvisoReciboCaja($con, $ams));
    }

    /**
     * Settlement 31 as AMS has it.
     *
     * @return array<string, mixed>
     */
    private function document(mysqli $con): array
    {
        $date = $this->rows($con, 'SELECT fecha FROM tesoliquidapredial WHERE idpredial = 31')[0][0];

        return [
            'consecutive' => 31, 'amount' => '1500', 'administrative_charge' => '0', 'concept' => 'Predial', 'cadastral_code' => '01020003',
            'issued_at' => $date === '0000-00-00' ? '2026-01-01' : $date,
            'payer' => ['identification_number' => '900', 'name' => 'ANA PEREZ', 'order' => 0, 'owner_total' => 1],
            'years' => [self::documentYear(2026, ['property' => '1500', 'total' => '1500'])],
        ];
    }

    /**
     * What AMS was told that was paid: the amount and the document of each receipt.
     *
     * @return list<array{string, int}>
     */
    private function amsPayments(): array
    {
        $payments = [];
        foreach (array_keys((array) $this->amsCalls) as $call) {
            if ($this->amsCalls[$call]['request']->getMethod() === 'POST') {
                $payments[] = [$this->amsBody($call)['amount'], $this->amsBody($call)['consecutive']];
            }
        }

        return $payments;
    }

    /**
     * Las tablas que escribe un recibo, para ver que la vista previa no las toca.
     *
     * @return list<list<list<string|null>>>
     */
    private function snapshot(mysqli $con): array
    {
        return array_map(
            fn (string $table): array => $this->rows($con, "SELECT * FROM {$table}"),
            ['tesoreciboscaja', 'tesoreciboscaja_det', 'comprobante_cab', 'comprobante_det', 'pptorecibocajappto', 'tesorecaudos', 'tesoliquidapredial', 'tesoprediosavaluos', 'tesoindustria', 'pptocuentaspptoinicial', 'auditoria'],
        );
    }
}

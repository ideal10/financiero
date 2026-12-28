<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\CambioBanco\CambioBancoRecorder;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\TipoDocumento;
use mysqli;
use PHPUnit\Framework\TestCase;

final class CambioBancoRecorderTest extends TestCase
{
    use CambioBancoTables;

    public function test_a_disbursement_moves_with_its_voucher_its_history_and_its_audit(): void
    {
        $con = $this->database();
        $number = $this->create($con);

        $this->assertSame(2, $this->change($con, TipoDocumento::Egreso, $number, '111017', ['referencia' => '80']));

        $this->assertSame([['111017', '999', 'transferencia', '80']], $this->rows($con, 'SELECT banco, cuentabanco, pago, cheque FROM tesoegresos'));
        $this->assertSame([['111017', '80'], ['111017', '80']], $this->rows($con, "SELECT cuenta, cheque FROM comprobante_det WHERE tipo_comp = 6 AND numerotipo = {$number} AND valcredito > 0"));
        $this->assertSame([['2401'], ['2402']], $this->rows($con, "SELECT cuenta FROM comprobante_det WHERE tipo_comp = 6 AND numerotipo = {$number} AND valdebito > 0 ORDER BY id_det"));
        $this->assertSame(
            [['egresos', '1', 'jdoe', 'Se pagó de otra cuenta', '111006', '111017', '678', '999', '77', '80']],
            $this->rows($con, 'SELECT tipo, orden, usuario, causa, cuenta_ant, cuenta_nueva, numero_ant, numero_nuevo, referencia_ant, referencia_nueva FROM tesocambios_banco'),
        );
        $audit = $con->query("SELECT accion, detalle FROM auditoria WHERE nombre_funcion = 'Cambio banco egreso'")->fetch_assoc();
        $this->assertSame('editar', $audit['accion']);
        foreach (['1 de 3', 'Cuenta contable|111006|111017', '77|80'] as $text) {
            $this->assertStringContainsString($text, $audit['detalle']);
        }
    }

    public function test_the_bank_changes_three_times_and_no_more(): void
    {
        $con = $this->database();
        $number = $this->create($con);

        $this->assertSame(2, $this->change($con, TipoDocumento::Egreso, $number, '111017'));
        $this->assertSame(1, $this->change($con, TipoDocumento::Egreso, $number, '111018'));
        $this->assertSame(0, $this->change($con, TipoDocumento::Egreso, $number, '111006'));

        $this->assertRefusedChange($con, TipoDocumento::Egreso, $number, '111017', 'No se puede cambiar el banco: ya se le cambió el banco 3 veces, el máximo permitido.');
        $this->assertSame([['1'], ['2'], ['3']], $this->rows($con, 'SELECT orden FROM tesocambios_banco ORDER BY orden'));
        $this->assertSame([['111006']], $this->rows($con, 'SELECT banco FROM tesoegresos'));
    }

    public function test_the_changes_made_before_count(): void
    {
        $con = $this->database();
        $number = $this->create($con);
        $con->query("INSERT INTO tesocambios_banco (tipo, numero, orden) VALUES ('egresos', {$number}, 1), ('egresos', {$number}, 2), ('recibos-caja', {$number}, 1)");

        $this->assertSame(0, $this->change($con, TipoDocumento::Egreso, $number, '111017'));
    }

    /** Antes se movían las líneas cuyo detalle dijera "banco", fueran o no de la cuenta. */
    public function test_only_the_lines_of_the_previous_account_move_whatever_their_detail_says(): void
    {
        $con = $this->database();
        $this->payroll($con, 5, '111006');
        $this->voucher($con, 17, 5, [['2424', 'LIBRANZA BANCO AGRARIO', 100, 0], ['2511', 'SUELDO', 200, 0], ['111006', 'Pago nomina ANA', 0, 300]]);

        $this->change($con, TipoDocumento::EgresoNomina, 5, '111017');

        $this->assertSame([['2424'], ['2511'], ['111017']], $this->rows($con, 'SELECT cuenta FROM comprobante_det WHERE tipo_comp = 17 ORDER BY id_det'));
    }

    public function test_a_document_that_differs_from_its_voucher_is_put_right(): void
    {
        $con = $this->database();
        $this->payroll($con, 5, '111006');
        $this->voucher($con, 17, 5, [['2511', 'SUELDO', 300, 0], ['111018', 'Pago', 0, 300]]);

        $document = $this->document(TipoDocumento::EgresoNomina, 5);
        $this->assertSame(['111018', '111006', ''], [$document->account, $document->storedAccount, $document->lockReason()]);
        $this->change($con, TipoDocumento::EgresoNomina, 5, '111006');

        $this->assertSame([['2511'], ['111006']], $this->rows($con, 'SELECT cuenta FROM comprobante_det WHERE tipo_comp = 17 ORDER BY id_det'));
    }

    public function test_the_new_account_needs_book_balance_for_a_payment(): void
    {
        $con = $this->database();
        $number = $this->create($con);
        $con->query("UPDATE comprobante_det SET valdebito = 100 WHERE cuenta = '111017'");

        try {
            $this->change($con, TipoDocumento::Egreso, $number, '111017');
            $this->fail('No debió dejar pagar sin saldo.');
        } catch (InvalidCambioBanco $e) {
            $this->assertStringContainsString('111017', $e->getMessage());
        }
        $this->assertSame([['111006', '0']], $this->rows($con, 'SELECT banco, (SELECT COUNT(*) FROM tesocambios_banco) FROM tesoegresos'));
    }

    public function test_a_disbursement_only_moves_to_the_accounts_of_its_sources(): void
    {
        $con = $this->database();
        $number = $this->create($con);
        $con->query("INSERT INTO teso_banco_fuente (banco, fuente) VALUES ('111018', '1.2.1')");

        $this->assertRefusedChange($con, TipoDocumento::Egreso, $number, '111017', CambioBancoRecorder::ACCOUNT_NOT_ALLOWED);
        $this->assertSame(2, $this->change($con, TipoDocumento::Egreso, $number, '111018'));
    }

    public function test_a_cheque_is_taken_from_the_new_account_and_the_previous_one_is_annulled(): void
    {
        $con = $this->database();
        $number = $this->create($con, ['tipo_pago' => 'cheque', 'cuenta_bancaria' => '123-45', 'documento' => '9']);

        $this->assertRefusedChange($con, TipoDocumento::Egreso, $number, '111017', CambioBancoRecorder::ACCOUNT_NOT_ALLOWED, ['forma' => 'cheque', 'referencia' => '10']);
        $this->change($con, TipoDocumento::Egreso, $number, '111005', ['forma' => 'cheque', 'referencia' => '10']);

        $this->assertSame([['10', 'P'], ['9', 'N']], $this->rows($con, 'SELECT cheque, estado FROM tesocheques ORDER BY cheque'));
        $this->assertSame([['10', 'S', ''], ['9', 'N', 'CAMBIO DE BANCO']], $this->rows($con, 'SELECT id_cheque, estado, motivo FROM tesoegresos_cheque ORDER BY id_cheque'));

        $this->change($con, TipoDocumento::Egreso, $number, '111017');
        $this->assertSame([['10', 'N'], ['9', 'N']], $this->rows($con, 'SELECT cheque, estado FROM tesocheques ORDER BY cheque'));
    }

    public function test_saving_without_changes_or_over_a_newer_version_is_refused(): void
    {
        $con = $this->database();
        $number = $this->create($con);
        $old = $this->document(TipoDocumento::Egreso, $number)->version();

        $this->assertRefusedChange($con, TipoDocumento::Egreso, $number, '111006', CambioBancoRecorder::NOTHING_CHANGED);
        $this->change($con, TipoDocumento::Egreso, $number, '111017');
        $this->assertRefusedChange($con, TipoDocumento::Egreso, $number, '111018', CambioBancoRecorder::STALE, ['version' => $old]);
    }

    public function test_reconciled_closed_annulled_and_unfunded_documents_are_locked(): void
    {
        $con = $this->database();
        $number = $this->create($con);
        $lock = fn (): string => $this->bankRecorder($con)->lockReason($this->document(TipoDocumento::Egreso, $number), $this->guardOf($con));
        $this->assertSame('', $lock());

        $con->query("INSERT INTO conciliacion VALUES ('6 {$number}', '111006', 1, '2026-03-01', '2026-03-31')");
        $this->assertStringContainsString('hasta el 31/03/2026', $lock());
        $con->query('DELETE FROM conciliacion');

        $con->query("UPDATE comprobante_det SET conciliacion_cierre = 1 WHERE tipo_comp = 6 AND cuenta = '111006'");
        $this->assertSame('está en una conciliación bancaria cerrada', $lock());
        $con->query('UPDATE comprobante_det SET conciliacion_cierre = NULL');

        $con->query("UPDATE tesoegresos SET fecha = '2025-12-31'");
        $this->assertSame('su fecha está en un periodo cerrado', $lock());

        $con->query("UPDATE tesoegresos SET pago = '', fecha = '2026-03-10'");
        $this->assertStringContainsString('sin situación de fondos', $lock());

        $con->query("UPDATE tesoegresos SET estado = 'R'");
        $this->assertSame('está reversado', $lock());
    }

    public function test_a_payment_with_its_cheque_and_transfer_apart_keeps_only_the_new_one(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesopagotercerosvigant VALUES (4, '900', '111006', '', '55', 300, 'GIRO', 'S', '2026-03-10', 'CSF')");
        $this->voucher($con, 15, 4, [['2407', 'GIRO', 300, 0], ['111006', 'GIRO', 0, 300]]);

        $this->change($con, TipoDocumento::EgresoNoPresupuestal, 4, '111018', ['forma' => 'cheque', 'referencia' => '12']);

        $this->assertSame([['111018', '12', '']], $this->rows($con, 'SELECT banco, cheque, transferencia FROM tesopagotercerosvigant'));
        $this->assertSame([['2407', ''], ['111018', '12']], $this->rows($con, 'SELECT cuenta, cheque FROM comprobante_det WHERE tipo_comp = 15 ORDER BY id_det'));
    }

    public function test_a_collection_received_in_cash_goes_to_the_bank_without_needing_balance(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesosinrecaudos VALUES (30, 'ARRIENDO', '900', '101')");
        $con->query("INSERT INTO tesosinreciboscaja VALUES (8, '2026-03-10', 30, 'caja', '110501', '', 400, 'S', '101')");
        $this->voucher($con, 25, 8, [['110501', 'ARRIENDO', 400, 0], ['1311', 'ARRIENDO', 0, 400]]);
        $con->query("UPDATE comprobante_det SET valdebito = 0 WHERE cuenta = '111017'");

        $this->change($con, TipoDocumento::IngresoInterno, 8, '111017');

        $this->assertSame([['111017', '', 'banco']], $this->rows($con, 'SELECT cuentabanco, cuentacaja, recaudado FROM tesosinreciboscaja'));
        $this->assertSame([['111017'], ['1311']], $this->rows($con, 'SELECT cuenta FROM comprobante_det WHERE tipo_comp = 25 ORDER BY id_det'));
        $this->assertSame([['caja', '']], $this->rows($con, 'SELECT forma_ant, forma_nueva FROM tesocambios_banco'));
    }

    public function test_a_transfer_collection_keeps_the_number_and_the_bank_of_the_account(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesorecaudotransferencia VALUES (3, 1, '2026-03-10', '700', '678', 'SGP', '900', 500, 'S', '1', '101'), (3, 1, '2026-03-20', '700', '678', 'REVERSION', '900', 500, 'R', '1', '301')");
        $this->voucher($con, 14, 3, [['111006', 'SGP', 500, 0], ['1337', 'SGP', 0, 500]]);

        $this->change($con, TipoDocumento::RecaudoTransferencia, 3, '111017');

        $this->assertSame([['101', '800', '999'], ['301', '700', '678']], $this->rows($con, 'SELECT tipo_mov, banco, ncuentaban FROM tesorecaudotransferencia ORDER BY tipo_mov'));
    }

    public function test_only_a_royalties_collection_may_have_no_voucher(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesorecaudotransferenciasgr VALUES (2, '2026-03-10', '800', '678', 'REGALIAS', '900', 500, 'S', '101')");
        $con->query("INSERT INTO tesorecaudotransferencia VALUES (3, 1, '2026-03-10', '800', '678', 'SGP', '900', 500, 'S', '1', '101')");

        $this->change($con, TipoDocumento::RecaudoSgr, 2, '111017');
        $this->assertSame([['999']], $this->rows($con, 'SELECT ncuentaban FROM tesorecaudotransferenciasgr'));
        $this->assertRefusedChange($con, TipoDocumento::RecaudoTransferencia, 3, '111017', 'No se puede cambiar el banco: no tiene un comprobante contable activo.');
    }

    public function test_an_account_without_number_is_refused_where_the_number_is_what_is_saved(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesobancosctas SET ncuentaban = '' WHERE cuenta = '111017'");
        $con->query("INSERT INTO tesorecaudotransferenciasgr VALUES (2, '2026-03-10', '800', '678', 'REGALIAS', '900', 500, 'S', '101')");

        $this->assertRefusedChange($con, TipoDocumento::RecaudoSgr, 2, '111017', CambioBancoRecorder::ACCOUNT_WITHOUT_NUMBER);
    }

    private function payroll(mysqli $con, int $number, string $account): void
    {
        $con->query("INSERT INTO tesoegresosnomina VALUES ({$number}, 12, '2026-03-10', 300, 'NOMINA MARZO', '{$account}', '1', '900', '678', 'S', 'transferencia', 'CSF', '201')");
    }

    /**
     * @param  array<string, string>  $input
     */
    private function assertRefusedChange(mysqli $con, TipoDocumento $type, int $number, string $account, string $message, array $input = []): void
    {
        $before = $this->rows($con, 'SELECT COUNT(*) FROM tesocambios_banco');
        try {
            $this->change($con, $type, $number, $account, $input);
            $this->fail('Debió rechazar el cambio: '.$message);
        } catch (InvalidCambioBanco $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame($before, $this->rows($con, 'SELECT COUNT(*) FROM tesocambios_banco'));
    }
}

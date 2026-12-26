<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalRecorder;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalCatalog;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalReflejo;
use Modules\Tesoreria\EgresoNoPresupuestal\InvalidEgresoNoPresupuestal;
use mysqli;
use PHPUnit\Framework\TestCase;

final class EgresoNoPresupuestalRecorderTest extends TestCase
{
    use DisbursementTables;

    private const array TWO_LINES = [
        ['tipo' => 'R', 'codigo' => '01', 'cc' => '01', 'valor' => 1000],
        ['tipo' => 'I', 'codigo' => '80', 'cc' => '02', 'valor' => '500.50'],
    ];

    public function test_it_saves_the_document_and_discharges_each_concept_against_the_bank(): void
    {
        $con = $this->disbursementDatabase();

        $this->assertSame(1, $this->create($con, ['lineas' => self::TWO_LINES, 'resolucion' => '045', 'fecha_resolucion' => '2026-03-01'], 'abc.pdf'));

        // El valor es lo que se paga, y cc el centro de costo de la primera línea.
        $this->assertSame([['1', '900', '111006', '', 'TR-9', '1500.5', '', 'Pago de retenciones', '01', 'S', '2026-03-10', 'CSF', '', '045', '2026-03-01', 'abc.pdf']], $this->rows($con, 'SELECT * FROM tesopagotercerosvigant'));
        $this->assertSame([['1', '01', 'R', '1000', '243601', 'S', '01'], ['1', '80', 'I', '500.5', '290580', 'S', '02']], $this->rows($con, 'SELECT id_pago, movimiento, tipo, valor, cuenta, estado, cc FROM tesopagotercerosvigant_det'));
        $this->assertSame([['15', '1', '2026-03-10', 'Pago de retenciones', '1500.5', '1500.5', '1']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([
            ['243601', '900', '01', 'Pago de retenciones - R - 01 - RETEFUENTE', 'TR-9', '1000', '0'],
            ['111006', '900', '01', 'Pago de retenciones - R - 01 - RETEFUENTE', 'TR-9', '0', '1000'],
            ['290580', '900', '02', 'Pago de retenciones - I - 80 - SOBRETASA AMBIENTAL', 'TR-9', '500.5', '0'],
            ['111006', '900', '02', 'Pago de retenciones - I - 80 - SOBRETASA AMBIENTAL', 'TR-9', '0', '500.5'],
        ], $this->rows($con, 'SELECT cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
    }

    public function test_the_same_concept_twice_keeps_both_lines(): void
    {
        $con = $this->disbursementDatabase();

        $this->create($con, ['lineas' => [self::TWO_LINES[0], [...self::TWO_LINES[0], 'valor' => 7]]]);

        $this->assertSame([['1000'], ['7']], $this->rows($con, 'SELECT valor FROM tesopagotercerosvigant_det ORDER BY id'));
    }

    public function test_a_withholding_is_taken_from_each_concept_by_its_share(): void
    {
        $con = $this->disbursementDatabase();

        $this->create($con, [
            'lineas' => [['tipo' => 'R', 'codigo' => '01', 'cc' => '01', 'valor' => 900], ['tipo' => 'I', 'codigo' => '80', 'cc' => '01', 'valor' => 100]],
            'retenciones' => [['id' => '7', 'valor' => 10.55]],
        ]);

        $this->assertSame([['7', '1', '10.55', 'S']], $this->rows($con, 'SELECT id_retencion, id_egreso, valor, estado FROM tesopagotercerosvigant_retenciones'));
        $this->assertSame([
            ['243601', '01', '890.5', '0'],
            ['111006', '01', '0', '890.5'],
            ['290580', '01', '98.95', '0'],
            ['111006', '01', '0', '98.95'],
            ['240701', '01', '0', '6.33'],
            ['240702', '01', '0', '4.22'],
            ['243601', '01', '9.5', '0'],
            ['290580', '01', '1.05', '0'],
        ], $this->voucher($con));
        $this->assertSame([['1000', '1000']], $this->rows($con, 'SELECT total_debito, total_credito FROM comprobante_cab'));
    }

    public function test_a_withholding_goes_to_the_cost_center_of_each_concept(): void
    {
        $con = $this->disbursementDatabase();

        $this->create($con, ['lineas' => self::TWO_LINES, 'retenciones' => [['id' => '20', 'valor' => 150.05]]]);

        $this->assertSame([['01', '1000', '1000'], ['02', '500.5', '500.5']], $this->rows($con, 'SELECT centrocosto, ROUND(SUM(valdebito), 2), ROUND(SUM(valcredito), 2) FROM comprobante_det GROUP BY centrocosto ORDER BY centrocosto'));
        $this->assertSame([['01', '100'], ['02', '50.05']], $this->rows($con, "SELECT centrocosto, valcredito FROM comprobante_det WHERE cuenta = '243613' ORDER BY id_det"));
    }

    public function test_everything_withheld_leaves_nothing_for_the_bank(): void
    {
        $con = $this->disbursementDatabase();

        $this->create($con, ['retenciones' => [['id' => '20', 'valor' => 1000]]]);

        $this->assertSame([['243613', '01', '0', '1000'], ['243601', '01', '1000', '0']], $this->voucher($con));
    }

    public function test_it_pays_by_cheque_in_cash_or_without_funds(): void
    {
        $con = $this->disbursementDatabase();

        $this->create($con, ['forma' => 'cheque', 'cuenta' => '111005014', 'documento' => '77']);
        $this->create($con, ['forma' => 'caja']);
        $this->create($con, ['modo' => 'SSF', 'forma' => 'medio', 'medio' => '1']);

        $this->assertSame([
            ['111005014', '77', '', 'CSF', ''],
            ['110505', '', '', 'CSF', ''],
            ['480101', '', '', 'SSF', '1'],
        ], $this->rows($con, 'SELECT banco, cheque, transferencia, modopago, mediopago FROM tesopagotercerosvigant'));
        $this->assertSame([['111005014'], ['110505'], ['480101']], $this->rows($con, 'SELECT cuenta FROM comprobante_det WHERE valcredito > 0 ORDER BY id_det'));
        $this->assertSame(['cheque', 'caja', 'medio'], array_map(fn (int $number): string => $this->repository($con)->find($number)->paymentType ?? '', [1, 2, 3]));
    }

    public function test_a_concept_without_an_account_saves_nothing(): void
    {
        $con = $this->disbursementDatabase();

        $this->assertRefused('I - 82 - DE TERCEROS no tiene cuenta contable', fn () => $this->create($con, ['lineas' => [['tipo' => 'I', 'codigo' => '82', 'cc' => '01', 'valor' => 5]]]));
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = 'E2'");
        $this->assertRefused('ESTAMPILLA no se puede contabilizar', fn () => $this->create($con, ['retenciones' => [['id' => '7', 'valor' => 5]]]));

        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM tesopagotercerosvigant), (SELECT COUNT(*) FROM comprobante_cab)'));
    }

    public function test_a_closed_date_is_refused(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("UPDATE conceptoscontables_det SET fechainicial = '2010-01-01'");

        $this->assertRefused(EgresoNoPresupuestalRecorder::NOT_ALLOWED, fn () => $this->create($con, ['fecha' => '2019-12-31']));
    }

    public function test_updating_keeps_the_number_and_the_file(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con, ['modo' => 'SSF', 'medio' => '1', 'resolucion' => '045', 'lineas' => self::TWO_LINES, 'retenciones' => [['id' => '7', 'valor' => 10]]], 'abc.pdf');
        $con->query("UPDATE tesopagotercerosvigant SET mes = '03'");

        $this->update($con, ['modo' => 'SSF', 'medio' => '1', 'resolucion' => '046', 'fecha' => '2026-04-01', 'lineas' => [['tipo' => 'R', 'codigo' => '13', 'cc' => '02', 'valor' => 70]]]);

        $this->assertSame([['1', '480101', '70', '03', '02', 'S', '2026-04-01', 'SSF', '1', '046', 'abc.pdf']], $this->rows($con, 'SELECT id_pago, banco, valor, mes, cc, estado, fecha, modopago, mediopago, numero_resolucion, archivo FROM tesopagotercerosvigant'));
        $this->assertSame([['13', 'R', '70']], $this->rows($con, 'SELECT movimiento, tipo, valor FROM tesopagotercerosvigant_det'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesopagotercerosvigant_retenciones'));
        $this->assertSame([['243613', '02', '70', '0'], ['480101', '02', '0', '70']], $this->voucher($con));
        $this->assertSame([['1', '2026-04-01', '1']], $this->rows($con, 'SELECT numerotipo, fecha, estado FROM comprobante_cab'));
        $audit = $this->lastAudit($con);
        $this->assertStringContainsString('045 → 046', $audit);
        $this->assertStringContainsString('1,500.50 → 70.00', $audit);
        $this->assertStringContainsString('Retención practicada', $audit);
    }

    public function test_updating_can_remove_the_file(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con, file: 'abc.pdf');

        $this->recorder($con)->update(1, $this->disbursement($con), $this->guard($con), $this->context(), '');

        $this->assertSame([['']], $this->rows($con, 'SELECT archivo FROM tesopagotercerosvigant'));
    }

    public function test_updating_checks_the_stored_date_too(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con);
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        $this->assertRefused(EgresoNoPresupuestalRecorder::NOT_ALLOWED, fn () => $this->update($con, ['fecha' => '2026-05-01']));
        $this->assertRefused(EgresoNoPresupuestalRecorder::NOT_ALLOWED_TO_ANNUL, fn () => $this->recorder($con)->annul(1, $this->guard($con), $this->context()));
    }

    public function test_annulling_reaches_every_table_and_the_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con, ['retenciones' => [['id' => '7', 'valor' => 10]]]);

        $this->recorder($con)->annul(1, $this->guard($con), $this->context());

        $this->assertSame([['N', 'N', 'N', '0']], $this->rows($con, 'SELECT (SELECT estado FROM tesopagotercerosvigant), (SELECT estado FROM tesopagotercerosvigant_det), (SELECT estado FROM tesopagotercerosvigant_retenciones), (SELECT estado FROM comprobante_cab)'));
        $this->assertStringContainsString('Activo → Anulado', $this->lastAudit($con));
    }

    public function test_an_annulled_one_cannot_be_changed_or_annulled_again(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con);
        $this->recorder($con)->annul(1, $this->guard($con), $this->context());

        $this->assertRefused(EgresoNoPresupuestalRecorder::NOT_ACTIVE, fn () => $this->update($con));
        $this->assertRefused(EgresoNoPresupuestalRecorder::NOT_ACTIVE, fn () => $this->recorder($con)->annul(1, $this->guard($con), $this->context()));
        $this->assertRefused('El egreso 9 no existe.', fn () => $this->recorder($con)->annul(9, $this->guard($con), $this->context()));
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesopagotercerosvigant'));
    }

    public function test_creating_audits_what_was_saved(): void
    {
        $con = $this->disbursementDatabase();

        $this->create($con, ['retenciones' => [['id' => '7', 'valor' => 10]]]);

        $this->assertSame([['crear', 'Otros Egresos', '1']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        foreach (['Pago de retenciones', 'TR-9', '1,000.00', 'Retención por pagar', 'Retención practicada', '243601'] as $text) {
            $this->assertStringContainsString($text, $this->lastAudit($con));
        }
    }

    public function test_reflecting_gives_the_same_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con, ['lineas' => self::TWO_LINES, 'retenciones' => [['id' => '7', 'valor' => 150.05]]]);

        $lines = (new EgresoNoPresupuestalReflejo(new EgresoNoPresupuestalCatalog($con)))->lines($this->repository($con)->find(1) ?? $this->fail());

        $this->assertEquals($this->voucher($con), array_map(static fn ($line): array => [$line->account, $line->costCenter, (string) (float) $line->debit, (string) (float) $line->credit], $lines));
    }

    public function test_one_with_lost_lines_is_not_reflected(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con, ['lineas' => self::TWO_LINES]);
        $con->query("DELETE FROM tesopagotercerosvigant_det WHERE tipo = 'I'");

        $this->assertRefused(EgresoNoPresupuestalReflejo::INCOMPLETE, fn () => (new EgresoNoPresupuestalReflejo(new EgresoNoPresupuestalCatalog($con)))->lines($this->repository($con)->find(1) ?? $this->fail()));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function update(mysqli $con, array $changes = []): void
    {
        $this->recorder($con)->update(1, $this->disbursement($con, $changes), $this->guard($con), $this->context());
    }

    private function lastAudit(mysqli $con): string
    {
        return (string) json_encode(json_decode($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0], true), JSON_UNESCAPED_UNICODE);
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
        } catch (InvalidEgresoNoPresupuestal $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }
        $this->fail('Se esperaba un rechazo: '.$message);
    }
}

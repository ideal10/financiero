<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use App\Audit\AuditContext;
use App\Query;
use Modules\Tesoreria\BienesServicios\InvalidLiquidacion;
use Modules\Tesoreria\BienesServicios\Liquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use Modules\Tesoreria\BienesServicios\LiquidacionRecorder;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The recorder writes what teso-liquidabienesservicios.php wrote, quirks
 * included; each quirk has its own test so a later fix is a deliberate change.
 * The voucher goes through VoucherStore, which refuses unbalanced lines and
 * writes no voucher without lines.
 */
final class LiquidacionRecorderTest extends TestCase
{
    use SettlementTables;

    public function test_it_saves_the_settlement_its_incomes_and_its_voucher(): void
    {
        $con = $this->database();

        $number = $this->record($con, $this->settlement([$this->line('1000')]));

        $this->assertSame(8, $number);
        $this->assertSame([['8', '8', '2026-03-10', '2026', '900', '1000', 'VENTA', 'S', '', '1']], $this->rows($con, 'SELECT id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado, cc, tipo_causacion FROM tesobienesservicios WHERE id_recaudo = 8'));
        $this->assertSame([['8', '01', '1000', 'S', '01', '1.2.1', '0', '']], $this->rows($con, 'SELECT id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva FROM tesobienesservicios_det'));
        $this->assertSame([['8', '41', '2026-03-10', 'VENTA', '0', '1000', '1000', '0', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab'));
        $this->assertSame([
            ['41 8', '410', '900', '01', 'Causacion SOFTWARE', '', '0', '1000', '1', '2026'],
            ['41 8', '130', '900', '01', 'Causacion SOFTWARE', '', '1000', '0', '1', '2026'],
        ], $this->voucherLines($con));
    }

    public function test_the_voucher_takes_every_parametrization_dated_before_the_settlement(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, 'C', '03', '131', false, '2025-01-01');
        $this->conceptAccount($con, 'C', '03', '132', true, '2025-01-01');
        $this->conceptAccount($con, 'C', '03', '999', true, '2026-03-10');

        $this->record($con, $this->settlement([$this->line('1000')]));

        $this->assertSame(['410', '130', '131', '132'], array_column($this->voucherLines($con), 1));
    }

    public function test_a_parametrization_that_does_not_balance_saves_nothing(): void
    {
        $con = $this->database();
        $this->conceptAccount($con, 'C', '03', '131', true, '2025-01-01');

        try {
            $this->record($con, $this->settlement([$this->line('1000')]));
            $this->fail('An unbalanced voucher was saved.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteChangeRules::UNBALANCED, $e->getMessage());
        }

        $this->assertSame([['0'], ['0']], [$this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab')[0], $this->rows($con, 'SELECT COUNT(*) FROM tesobienesservicios WHERE id_recaudo = 8')[0]]);
    }

    public function test_the_vat_is_booked_by_the_last_income_looked_up_against_the_causation_debit(): void
    {
        $con = $this->database();
        $line = LiquidacionLine::calculate('01', 'SOFTWARE', '01', '', '1190', '01', '03', '1', true, ['percentage' => '19', 'name' => 'IVA']);

        $this->record($con, $this->settlement([$line], isTaxed: true));

        $this->assertSame([
            ['41 8', '410', '900', '01', 'Causacion SOFTWARE', '', '0', '1000', '1', '2026'],
            ['41 8', '130', '900', '01', 'Causacion SOFTWARE', '', '1000', '0', '1', '2026'],
            ['41 8', '240', '900', '01', 'IVA 01 SOFTWARE', '', '0', '190', '1', '2026'],
            ['41 8', '130', '900', '01', 'IVA 01 SOFTWARE', '', '190', '0', '1', '2026'],
        ], $this->voucherLines($con));
        $this->assertSame([['1000', '190', '01']], $this->rows($con, 'SELECT valor, iva, cod_iva FROM tesobienesservicios_det'));

        $con->query('DELETE FROM comprobante_det');
        $this->record($con, $this->settlement([$line], isTaxed: false));
        $this->assertSame(['Causacion SOFTWARE', 'Causacion SOFTWARE'], array_column($this->voucherLines($con), 4));
    }

    public function test_each_withholding_is_booked_once_per_line(): void
    {
        $con = $this->database();
        $withholding = new RetencionLiquidacion('6', '06 - ESTAMPILLAS', '2', 20.0);

        $this->record($con, $this->settlement([$this->line('1000'), $this->line('500')], [$withholding]));

        $lines = array_values(array_filter($this->voucherLines($con), fn (array $line): bool => str_starts_with($line[4], 'Retención')));
        $this->assertSame([
            ['41 8', '290', '900', '01', 'Retención 06 SOFTWARE', '', '20', '0', '1', '2026'],
            ['41 8', '130', '900', '01', 'Retención 06 SOFTWARE', '', '0', '20', '1', '2026'],
            ['41 8', '290', '900', '01', 'Retención 06 SOFTWARE', '', '20', '0', '1', '2026'],
            ['41 8', '130', '900', '01', 'Retención 06 SOFTWARE', '', '0', '20', '1', '2026'],
        ], $lines);
        $this->assertSame([['6', '8', '2.00', '20', 'S', '', '']], $this->rows($con, 'SELECT * FROM tesobienesservicios_retenciones'));
    }

    public function test_a_withholding_listed_twice_is_saved_once(): void
    {
        $con = $this->database();
        $withholding = new RetencionLiquidacion('6', '06 - ESTAMPILLAS', '2', 20.0);

        $this->record($con, $this->settlement([$this->line('1000')], [$withholding, $withholding]));

        $this->assertCount(1, $this->rows($con, 'SELECT * FROM tesobienesservicios_retenciones'));
    }

    public function test_without_causation_no_voucher_is_written(): void
    {
        $con = $this->database();

        $this->record($con, $this->settlement([$this->line('1000')], causation: '2'));

        $this->assertSame([], $this->voucherLines($con));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
        $this->assertSame([['ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - VENTA', '2']], $this->rows($con, 'SELECT concepto, tipo_causacion FROM tesobienesservicios WHERE id_recaudo = 8'));
    }

    public function test_a_line_without_accounting_concept_books_nothing(): void
    {
        $con = $this->database();
        $line = LiquidacionLine::calculate('01', 'SOFTWARE', '01', '', '1000', '', '', '1', false, null);

        $this->record($con, $this->settlement([$line]));

        $this->assertSame([], $this->voucherLines($con));
        $this->assertSame([['1000']], $this->rows($con, 'SELECT valortotal FROM tesobienesservicios WHERE id_recaudo = 8'));
    }

    public function test_a_closed_period_saves_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        try {
            $this->record($con, $this->settlement([$this->line('1000')]));
            $this->fail('It saved in a closed period.');
        } catch (InvalidLiquidacion $e) {
            $this->assertSame('No Tiene los Permisos para Modificar este Documento', $e->getMessage());
        }

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_saving_writes_the_audit_log(): void
    {
        $con = $this->database();

        (new LiquidacionRecorder($con, new PeriodoCerrado($con), new LiquidacionCatalog($con)))
            ->record($this->settlement([$this->line('1000')]), 'jdoe', new AuditContext(4, 1922, 1, '10.0.0.1', '2026-03-10 09:30:00'));

        $this->assertSame([['4', '1922', '1', 'crear', '10.0.0.1', 'Liquidación bienes y servicios', '2026-03-10 09:30:00', '8']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo FROM auditoria'));
        $this->assertStringContainsString('Concepto|VENTA', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_a_closed_period_writes_no_audit_log(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        try {
            (new LiquidacionRecorder($con, new PeriodoCerrado($con), new LiquidacionCatalog($con)))
                ->record($this->settlement([$this->line('1000')]), 'jdoe', new AuditContext(4, 1922, 1, '10.0.0.1', '2026-03-10 09:30:00'));
        } catch (InvalidLiquidacion) {
        }

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    private function database(): mysqli
    {
        $con = $this->settlementDatabase();
        $con->query("INSERT INTO tesobienesservicios VALUES (7, 7, '2026-01-01', '2026', '1', 1, 'X', 'S', '', '1')");
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', 'jdoe', '2026-01-01', '')");
        $con->query("INSERT INTO conceptoscontables VALUES ('01', 'IVA GENERADO', '4', 'IG', '19')");
        $con->query("INSERT INTO tesoretenciones_det (codigo, conceptoingreso, tipoconce) VALUES ('06', '14', 'RE-RI')");
        $this->conceptAccount($con, 'C', '03', '410', false);
        $this->conceptAccount($con, 'C', '03', '130', true);
        $this->conceptAccount($con, 'IG', '01', '240', false);
        $this->conceptAccount($con, 'RI', '14', '290', true);
        $con->query('DELETE FROM tesobienesservicios_det');

        return $con;
    }

    private function line(string $value): LiquidacionLine
    {
        return LiquidacionLine::calculate('01', 'Software', '01', '1.2.1', $value, '', '03', '1', false, null);
    }

    /**
     * @param  list<LiquidacionLine>  $lines
     * @param  list<RetencionLiquidacion>  $withholdings
     */
    private function settlement(array $lines, array $withholdings = [], string $causation = '1', bool $isTaxed = false): Liquidacion
    {
        return new Liquidacion('2026-03-10', '2026', $causation, '', 'venta', '900', $isTaxed, $lines, $withholdings);
    }

    private function record(mysqli $con, Liquidacion $settlement): int
    {
        return (new LiquidacionRecorder($con, new PeriodoCerrado($con), new LiquidacionCatalog($con)))->record($settlement, 'jdoe');
    }

    /**
     * @return list<list<string>>
     */
    private function voucherLines(mysqli $con): array
    {
        return $this->rows($con, 'SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia FROM comprobante_det ORDER BY id_det');
    }

    /**
     * @return list<list<string>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map('strval', array_values($row)), Query::select($con, $sql));
    }
}

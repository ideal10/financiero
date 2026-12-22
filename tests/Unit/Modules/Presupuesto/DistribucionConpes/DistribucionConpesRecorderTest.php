<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\DistribucionConpes;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesRecorder;
use Modules\Presupuesto\DistribucionConpes\InvalidDistribucionConpes;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * El registrador escribe lo que escribía el botón Guardar de
 * ccp-distribucionconpes.php y ccp-editadistribucionconpes.php; cada error
 * corregido tiene su test.
 */
final class DistribucionConpesRecorderTest extends TestCase
{
    use ConpesTables;

    public function test_it_saves_the_header_lines_voucher_and_audit(): void
    {
        $con = $this->conpesDatabase();
        $con->query("INSERT INTO presuconpes (id_conpes, nombre_conpes, fecha, tipo_conpes, vigencia, estado) VALUES (6, 'VIEJO', '2025-01-01', '', '2025', 'S')");

        $number = $this->create($con);

        $this->assertSame(7, $number);
        $this->assertSame([['7', 'DISTRIBUCION CONPES MARZO', '2026-03-10', '', '2026', 'S']], $this->rows($con, 'SELECT id_conpes, nombre_conpes, fecha, tipo_conpes, vigencia, estado FROM presuconpes WHERE id_conpes = 7'));
        $this->assertSame([
            ['7', 'A', '01', '899999001', '50', '1000'],
            ['7', 'A', '01', '899999001', '53', '500'],
        ], $this->rows($con, 'SELECT id_conpes, tipomov, cc, tercero, codigo, valor FROM presuconpes_det ORDER BY id_det'));
        $this->assertSame([['7', '24', '2026-03-10', 'DISTRIBUCION CONPES MARZO', '0', '1500', '1500', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([
            ['24 7', '133704001', '899999001', '01', 'CONPES 50 - S - SGP EDUCACION CALIDAD', '1000', '0'],
            ['24 7', '440818001', '899999001', '01', 'CONPES 50 - S - SGP EDUCACION CALIDAD', '0', '1000'],
            ['24 7', '133704002', '899999001', '01', 'CONPES 53 - S - SGP GRATUIDAD', '300', '0'],
            ['24 7', '440818002', '899999001', '01', 'CONPES 53 - S - SGP GRATUIDAD', '0', '300'],
            ['24 7', '440818003', '899999001', '01', 'CONPES 53 - S - SGP GRATUIDAD', '0', '200'],
            ['24 7', '133704003', '899999001', '01', 'CONPES 53 - S - SGP GRATUIDAD', '200', '0'],
        ], $this->rows($con, 'SELECT id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['5', '381', '3', 'crear', 'Distribución CONPES', '7']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $this->assertStringContainsString('DISTRIBUCION CONPES MARZO', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_decreasing_swaps_the_debit_and_credit(): void
    {
        $con = $this->conpesDatabase();

        $this->create($con, ['lineas' => json_encode([['tipo' => 'D', 'ingreso' => '50', 'tercero' => '800', 'centro_costo' => '02', 'valor' => '75.5']])]);

        $this->assertSame([
            ['133704001', '800', '02', '0', '75.5'],
            ['440818001', '800', '02', '75.5', '0'],
        ], $this->rows($con, 'SELECT cuenta, tercero, centrocosto, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
    }

    public function test_the_server_reads_each_code_and_refuses_what_it_cannot_find(): void
    {
        $con = $this->conpesDatabase();
        $line = ['tipo' => 'A', 'ingreso' => '50', 'tercero' => '800', 'centro_costo' => '01', 'valor' => '10'];

        $this->assertRefused($con, [...$line, 'ingreso' => '60'], sprintf(DistribucionConpesRecorder::INCOME_NOT_FOUND, '60'));
        $this->assertRefused($con, [...$line, 'ingreso' => '51'], sprintf(DistribucionConpesRecorder::INCOME_NOT_FOUND, '51'));
        $this->assertRefused($con, [...$line, 'tercero' => '1'], sprintf(DistribucionConpesRecorder::THIRD_PARTY_NOT_FOUND, '1'));
        $this->assertRefused($con, [...$line, 'centro_costo' => '09'], sprintf(DistribucionConpesRecorder::COST_CENTER_NOT_FOUND, '09'));
        // The legacy page saved it without voucher lines.
        $this->assertRefused($con, [...$line, 'ingreso' => '52'], sprintf(DistribucionConpesRecorder::NO_ACCOUNTS, '52 SGP SIN CUENTAS'));
    }

    public function test_a_locked_date_leaves_nothing_written(): void
    {
        $con = $this->conpesDatabase();

        try {
            $this->create($con, ['fecha' => '2025-12-31']);
            $this->fail('Se esperaba el rechazo de la fecha bloqueada.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['0', '0', '0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM presuconpes), (SELECT COUNT(*) FROM presuconpes_det), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)'));
    }

    public function test_editing_keeps_the_number_replaces_the_lines_and_voucher_and_audits_the_changes(): void
    {
        $con = $this->conpesDatabase();
        $number = $this->create($con);

        $this->recorder($con)->update($number, $this->newDocument([
            'fecha' => '2026-03-12',
            'concepto' => 'CONPES MARZO CORREGIDO',
            'lineas' => json_encode([['tipo' => 'A', 'ingreso' => '50', 'tercero' => '899999001', 'centro_costo' => '01', 'valor' => '1200']]),
        ]), $this->guard($con), $this->audit());

        $this->assertSame([['1', 'CONPES MARZO CORREGIDO', '2026-03-12', 'S']], $this->rows($con, 'SELECT id_conpes, nombre_conpes, fecha, estado FROM presuconpes'));
        $this->assertSame([['1', 'A', '50', '1200']], $this->rows($con, 'SELECT id_conpes, tipomov, codigo, valor FROM presuconpes_det'));
        $this->assertSame([['1', '2026-03-12', 'CONPES MARZO CORREGIDO', '1200', '1']], $this->rows($con, 'SELECT numerotipo, fecha, concepto, total_debito, estado FROM comprobante_cab'));
        $this->assertSame([['133704001', '1200', '0'], ['440818001', '0', '1200']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $edit = $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0];
        $this->assertStringContainsString('2026-03-10 → 2026-03-12', $edit);
        $this->assertStringContainsString('53', $edit);
    }

    public function test_annulling_annuls_the_header_and_voucher_keeps_the_lines_and_audits_the_reason(): void
    {
        $con = $this->conpesDatabase();
        $number = $this->create($con);

        $this->recorder($con)->annul($number, 'REGISTRADO DOS VECES', $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM presuconpes'));
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM presuconpes_det'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab'));
        $annulment = $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0];
        $this->assertStringContainsString('REGISTRADO DOS VECES', $annulment);
        $this->assertStringContainsString('Activo → Anulado', $annulment);

        $this->assertRefusedAction(fn () => $this->recorder($con)->annul($number, 'OTRA VEZ ANULADO', $this->guard($con), $this->audit()), DistribucionConpesRecorder::NOT_ACTIVE);
        $this->assertRefusedAction(fn () => $this->recorder($con)->update($number, $this->newDocument(), $this->guard($con), $this->audit()), DistribucionConpesRecorder::NOT_ACTIVE);
    }

    public function test_annulling_needs_a_reason_and_an_open_date(): void
    {
        $con = $this->conpesDatabase();
        $number = $this->create($con);
        $con->query("INSERT INTO presuconpes (id_conpes, nombre_conpes, fecha, tipo_conpes, vigencia, estado) VALUES (9, 'VIEJO', '2025-05-01', '', '2025', 'S')");

        $this->assertRefusedAction(fn () => $this->recorder($con)->annul($number, 'CORTA', $this->guard($con), $this->audit()), DistribucionConpesRecorder::SHORT_REASON);
        $this->assertRefusedAction(fn () => $this->recorder($con)->annul(9, 'REGISTRADO DOS VECES', $this->guard($con), $this->audit()), DistribucionConpesRecorder::LOCKED);
        $this->assertTrue($this->recorder($con)->canChange('S', '2026-03-10', 'jdoe'));
        $this->assertFalse($this->recorder($con)->canChange('S', '2025-05-01', 'jdoe'));
        $this->assertFalse($this->recorder($con)->canChange('N', '2026-03-10', 'jdoe'));
    }

    /**
     * @param  array<string, string>  $line
     */
    private function assertRefused(mysqli $con, array $line, string $message): void
    {
        $this->assertRefusedAction(fn () => $this->create($con, ['lineas' => json_encode([$line])]), $message);
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM presuconpes'));
    }

    private function assertRefusedAction(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail('Se esperaba el rechazo: '.$message);
        } catch (InvalidDistribucionConpes $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}

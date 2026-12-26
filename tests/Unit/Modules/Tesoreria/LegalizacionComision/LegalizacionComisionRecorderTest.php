<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LegalizacionComision;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\LegalizacionComision\InvalidLegalizacionComision;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionAsiento;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class LegalizacionComisionRecorderTest extends TestCase
{
    use SettlementTables;

    private const string ALL = 'SELECT consecutivo, fecha, cod_obligacion, valor_obligacion, valor_legalizacion, detalle, estado FROM teso_legalizacion ORDER BY consecutivo';

    private const string LINES = 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det';

    public function test_it_saves_the_settlement_its_attachments_and_its_voucher(): void
    {
        $con = $this->settlementDatabase();
        $this->savedRefund($con, value: '200');

        $number = $this->recorder($con)->create($this->settlement($con), $this->guard($con), $this->audit(), [['name' => 'Factura', 'path' => 'anexos/legalizaciones/a.pdf']]);

        $this->assertSame(1, $number);
        $this->assertSame([['1', '2026-03-10', '10', '700', '600.5', 'Comisión a Bogotá', 'S']], $this->rows($con, self::ALL));
        $this->assertSame([
            ['1', '900', '01', '511101', '500.5'],
            ['1', '9001234567', '02', '511102', '100'],
        ], $this->rows($con, 'SELECT consec_legalizacion, tercero, concepto, cuenta_contable, valor FROM teso_legalizacion_det ORDER BY id'));
        $this->assertSame([['1', 'Factura', 'anexos/legalizaciones/a.pdf']], $this->rows($con, 'SELECT consec_legalizacion, descripcion, anexo FROM teso_legalizacion_anexos'));
        $this->assertSame([['1', '48', '2026-03-10', '600.5', '600.5', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([
            ['511101', '900', '02', 'Legalizacion comision por concepto VIATICOS', '500.5', '0'],
            ['5101', '900', '02', 'Legalizacion comision por concepto VIATICOS', '0', '500.5'],
            ['511102', '9001234567', '02', 'Legalizacion comision por concepto TRANSPORTE', '100', '0'],
            ['5101', '900', '02', 'Legalizacion comision por concepto TRANSPORTE', '0', '100'],
        ], $this->rows($con, self::LINES));

        // En las dos auditorías: teso_auditoria la leen los PDF.
        $this->assertSame([['11', 'Crear', 'jdoe', '1']], $this->rows($con, 'SELECT teso_funciones_id, accion, usuario, consecutivo FROM teso_auditoria'));
        [[$action, $detail]] = $this->rows($con, 'SELECT accion, detalle FROM auditoria');
        $this->assertSame('crear', $action);
        foreach (['Obligación', '600.50', '9001234567', 'Factura (anexos', '511101'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
    }

    /**
     * Antes esto solo lo miraba el navegador.
     */
    public function test_it_refuses_what_the_obligation_does_not_allow(): void
    {
        $con = $this->settlementDatabase();
        $expense = static fn (float $value): array => ['gastos' => json_encode([['tercero' => '900', 'concepto' => '01', 'valor' => $value]])];

        $this->assertRefused($con, ['obligacion' => '11'], LegalizacionComisionRecorder::NOT_AVAILABLE);
        $this->assertRefused($con, ['obligacion' => '99'], LegalizacionComisionRecorder::NOT_AVAILABLE);
        $this->assertRefused($con, $expense(900.01), sprintf(LegalizacionComisionAsiento::TOO_HIGH, '900.01', '900.00'));
        $this->assertRefused($con, ['fecha' => '2026-01-31'], sprintf(LegalizacionComisionAsiento::TOO_EARLY, '01/02/2026'));
        $this->assertRefused($con, ['fecha' => '2025-12-31'], sprintf(LegalizacionComisionRecorder::NOT_ALLOWED, 'guardar'));
        $con->query("UPDATE conceptoscontables_det SET estado = 'N' WHERE codigo = '02'");
        $this->assertRefused($con, [], 'El concepto 02 - TRANSPORTE no tiene una cuenta contable vigente al 10/03/2026');
        $con->query("UPDATE tesoordenpago_cuenta SET estado = 'N'");
        $this->assertRefused($con, $expense(900), LegalizacionComisionAsiento::NO_ACCOUNT);
    }

    public function test_an_obligation_has_one_active_settlement_and_the_annulled_one_frees_it(): void
    {
        $con = $this->settlementDatabase();
        $recorder = $this->recorder($con);
        $recorder->create($this->settlement($con), $this->guard($con), $this->audit());
        $this->assertRefused($con, [], LegalizacionComisionRecorder::NOT_AVAILABLE, 1);

        $recorder->annul(1, $this->guard($con), $this->audit());

        $this->assertSame([['N', '0']], $this->rows($con, 'SELECT l.estado, c.estado AS comprobante FROM teso_legalizacion l JOIN comprobante_cab c ON c.numerotipo = l.consecutivo'));
        $this->assertSame([['crear', '1'], ['anular', '1']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria ORDER BY id'));
        $this->assertStringContainsString('Activo → Anulado', $this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0]);
        $this->assertSame(2, $recorder->create($this->settlement($con), $this->guard($con), $this->audit()));
    }

    /**
     * Antes se podía anular dos veces, y mandaba la fecha que enviaba el navegador.
     */
    public function test_an_annulled_or_closed_one_does_not_change(): void
    {
        $con = $this->settlementDatabase();
        $recorder = $this->recorder($con);
        $recorder->create($this->settlement($con), $this->guard($con), $this->audit());
        $refusal = function (callable $write): string {
            try {
                $write();
            } catch (InvalidLegalizacionComision $e) {
                return $e->getMessage();
            }

            return 'la cambió';
        };
        $annul = fn (int $number = 1) => $recorder->annul($number, $this->guard($con), $this->audit());
        $update = fn () => $recorder->update(1, $this->settlement($con), $this->guard($con), $this->audit());

        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");
        $this->assertSame(sprintf(LegalizacionComisionRecorder::NOT_ALLOWED, 'anular'), $refusal($annul));
        $this->assertSame(sprintf(LegalizacionComisionRecorder::NOT_ALLOWED, 'guardar'), $refusal($update));
        $con->query("UPDATE dominios SET valor_final = '2026-01-01'");
        $this->assertSame('La legalización 9 no existe.', $refusal(fn () => $annul(9)));
        $annul();
        $this->assertSame(LegalizacionComisionRecorder::NOT_ACTIVE, $refusal($annul));
        $this->assertSame(LegalizacionComisionRecorder::NOT_ACTIVE, $refusal($update));
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_an_edit_keeps_the_number_and_the_obligation_and_rewrites_the_rest(): void
    {
        $con = $this->settlementDatabase();
        $recorder = $this->recorder($con);
        $recorder->create($this->settlement($con), $this->guard($con), $this->audit(), [['name' => 'Factura', 'path' => 'a.pdf'], ['name' => 'Informe', 'path' => 'b.pdf']]);
        $this->savedRefund($con, value: '100');

        $changed = $this->settlement($con, ['fecha' => '2026-03-20', 'obligacion' => '12', 'detalle' => 'Corregida', 'gastos' => '[{"tercero":"900","concepto":"01","valor":800}]']);
        $recorder->update(1, $changed, $this->guard($con), $this->audit(), [['name' => 'Tiquete', 'path' => 'c.pdf']], [1, 99]);

        $this->assertSame([['1', '2026-03-20', '10', '800', '800', 'Corregida', 'S']], $this->rows($con, self::ALL));
        $this->assertSame([['511101', '900', '02', 'Legalizacion comision por concepto VIATICOS', '800', '0'], ['5101', '900', '02', 'Legalizacion comision por concepto VIATICOS', '0', '800']], $this->rows($con, self::LINES));
        $this->assertSame([['Informe'], ['Tiquete']], $this->rows($con, 'SELECT descripcion FROM teso_legalizacion_anexos ORDER BY id'));
        [[$action, $detail]] = $this->rows($con, 'SELECT accion, detalle FROM auditoria ORDER BY id DESC LIMIT 1');
        $this->assertSame('editar', $action);
        foreach (['600.50', '800.00', 'Tiquete (c.pdf)', 'Factura (a.pdf)', '2026-03-20'] as $text) {
            $this->assertStringContainsString($text, $detail);
        }
    }

    public function test_an_old_one_without_a_voucher_can_be_annulled(): void
    {
        $con = $this->settlementDatabase();
        $con->query("INSERT INTO teso_legalizacion (consecutivo, fecha, cod_obligacion, valor_obligacion, valor_legalizacion, detalle, estado) VALUES (7, '2026-03-01', 10, 900, 100, 'VIEJA', 'S')");

        $this->recorder($con)->annul(7, $this->guard($con), $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM teso_legalizacion'));
        $this->assertStringContainsString('No tenía uno activo', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function assertRefused(mysqli $con, array $changes, string $message, int $saved = 0): void
    {
        try {
            $this->recorder($con)->create($this->settlement($con, $changes), $this->guard($con), $this->audit());
            $this->fail('La guardó: '.$message);
        } catch (InvalidLegalizacionComision|InvalidComprobanteWrite $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame([[(string) $saved, (string) $saved]], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM teso_legalizacion), (SELECT COUNT(*) FROM comprobante_cab)'));
    }
}
